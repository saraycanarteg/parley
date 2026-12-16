<?php

namespace Tests\Unit;

use App\Enums\RolUsuario;
use App\Models\User;
use App\Services\JwtService;
use Carbon\Carbon;
use Firebase\JWT\JWT;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class JwtServiceTest extends TestCase
{
    private const SECRETO = 'secreto-solo-para-pruebas-unitarias-0001';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
    }

    private function usuario(RolUsuario $rol = RolUsuario::Usuario): User
    {
        $usuario = new User;
        $usuario->id = 42;
        $usuario->rol = $rol;

        return $usuario;
    }

    public function test_el_token_lleva_sub_rol_y_exp_a_15_minutos(): void
    {
        Carbon::setTestNow('2026-12-07 10:00:00');
        $servicio = new JwtService(self::SECRETO, 15);

        $datos = $servicio->validar($servicio->emitirAcceso($this->usuario(RolUsuario::Administrador)));

        $this->assertSame(42, $datos['sub']);
        $this->assertSame('ADMINISTRADOR', $datos['rol']);
        $this->assertSame(Carbon::now()->addMinutes(15)->getTimestamp(), $datos['exp']);
    }

    public function test_se_firma_con_hs256(): void
    {
        $token = (new JwtService(self::SECRETO))->emitirAcceso($this->usuario());

        $cabecera = json_decode(base64_decode(explode('.', $token)[0]), true);

        $this->assertSame('HS256', $cabecera['alg']);
    }

    public function test_un_usuario_sin_rol_cargado_es_usuario_normal(): void
    {
        $servicio = new JwtService(self::SECRETO);
        $usuario = new User;
        $usuario->id = 7;

        $this->assertSame('USUARIO', $servicio->validar($servicio->emitirAcceso($usuario))['rol']);
    }

    public function test_rechaza_un_token_vencido(): void
    {
        Carbon::setTestNow('2026-12-07 10:00:00');
        $servicio = new JwtService(self::SECRETO, 15);
        $token = $servicio->emitirAcceso($this->usuario());

        Carbon::setTestNow('2026-12-07 10:15:01');

        $this->assertNull($servicio->validar($token));
    }

    public function test_rechaza_una_firma_de_otra_clave(): void
    {
        $ajeno = (new JwtService('otra-clave-distinta-para-las-pruebas-002'))->emitirAcceso($this->usuario());

        $this->assertNull((new JwtService(self::SECRETO))->validar($ajeno));
    }

    public function test_rechaza_un_token_con_el_contenido_alterado(): void
    {
        $servicio = new JwtService(self::SECRETO);
        [$cabecera, , $firma] = explode('.', $servicio->emitirAcceso($this->usuario()));
        $alterado = rtrim(strtr(base64_encode('{"sub":"1","rol":"ADMINISTRADOR","exp":9999999999}'), '+/', '-_'), '=');

        $this->assertNull($servicio->validar("{$cabecera}.{$alterado}.{$firma}"));
    }

    public function test_rechaza_textos_que_no_son_un_jwt(): void
    {
        $servicio = new JwtService(self::SECRETO);

        foreach (['', 'abc', 'a.b.c', '...'] as $texto) {
            $this->assertNull($servicio->validar($texto), "Se aceptó: '{$texto}'");
        }
    }

    public function test_rechaza_un_token_sin_expiracion(): void
    {
        $sinExp = JWT::encode(['sub' => '42', 'rol' => 'USUARIO'], self::SECRETO, 'HS256');

        $this->assertNull((new JwtService(self::SECRETO))->validar($sinExp));
    }

    public function test_no_firma_con_un_secreto_corto_o_ausente(): void
    {
        foreach ([null, '', 'corto'] as $secreto) {
            try {
                (new JwtService($secreto))->emitirAcceso($this->usuario());
                $this->fail('Se firmó un token con un secreto inseguro.');
            } catch (RuntimeException $error) {
                $this->assertStringContainsString('JWT_SECRET', $error->getMessage());
            }
        }
    }

    public function test_no_acepta_un_token_sin_firma_alg_none(): void
    {
        $base64 = fn (array $partes) => rtrim(strtr(base64_encode(json_encode($partes)), '+/', '-_'), '=');
        $sinFirma = $base64(['typ' => 'JWT', 'alg' => 'none']).'.'.$base64(['sub' => '42', 'rol' => 'ADMIN', 'exp' => now()->addHour()->getTimestamp()]).'.';

        $this->assertNull((new JwtService(self::SECRETO))->validar($sinFirma));
    }

    public function test_solo_acepta_hs256_aunque_el_otro_algoritmo_use_el_mismo_secreto(): void
    {
        // HS512 exige una clave de 64 bytes o más para poder firmar
        $secreto = str_repeat('s', 64);
        $datos = ['sub' => '42', 'rol' => 'USUARIO', 'exp' => now()->addHour()->getTimestamp()];
        $servicio = new JwtService($secreto);

        $this->assertNotNull($servicio->validar(JWT::encode($datos, $secreto, 'HS256')), 'Con HS256 sí valdría.');
        $this->assertNull($servicio->validar(JWT::encode($datos, $secreto, 'HS512')));
    }

    public function test_rechaza_un_token_que_todavia_no_es_valido(): void
    {
        $futuro = JWT::encode([
            'sub' => '42', 'rol' => 'USUARIO',
            'nbf' => now()->addMinutes(5)->getTimestamp(),
            'exp' => now()->addHour()->getTimestamp(),
        ], self::SECRETO, 'HS256');

        $this->assertNull((new JwtService(self::SECRETO))->validar($futuro));
    }

    public function test_el_token_deja_de_valer_en_el_segundo_exacto_de_su_expiracion(): void
    {
        Carbon::setTestNow('2026-12-11 10:00:00');
        $servicio = new JwtService(self::SECRETO);
        $token = $servicio->emitirAcceso($this->usuario());

        Carbon::setTestNow('2026-12-11 10:14:59');
        $this->assertNotNull($servicio->validar($token), 'Un segundo antes todavía sirve.');

        Carbon::setTestNow('2026-12-11 10:15:00');
        $this->assertNull($servicio->validar($token), 'En el segundo de su expiración ya no.');
    }

    public function test_rechaza_un_token_al_que_le_falta_el_usuario_o_el_rol(): void
    {
        $exp = now()->addHour()->getTimestamp();
        $servicio = new JwtService(self::SECRETO);

        foreach ([['rol' => 'USUARIO', 'exp' => $exp], ['sub' => '42', 'exp' => $exp]] as $datos) {
            $this->assertNull($servicio->validar(JWT::encode($datos, self::SECRETO, 'HS256')));
        }
    }

    public function test_la_duracion_sigue_a_la_configuracion(): void
    {
        Carbon::setTestNow('2026-12-11 10:00:00');
        $servicio = new JwtService(self::SECRETO, minutos: 5);

        $this->assertSame(300, $servicio->duracionSegundos());
        $this->assertSame(now()->addMinutes(5)->getTimestamp(), $servicio->validar($servicio->emitirAcceso($this->usuario()))['exp']);
    }

    public function test_validar_tampoco_funciona_con_un_secreto_inseguro(): void
    {
        $this->expectException(RuntimeException::class);

        (new JwtService('corto'))->validar('a.b.c');
    }

    public function test_validar_no_deja_congelado_el_reloj_de_la_libreria(): void
    {
        $servicio = new JwtService(self::SECRETO);
        $servicio->validar($servicio->emitirAcceso($this->usuario()));

        $this->assertNull(JWT::$timestamp);
    }
}
