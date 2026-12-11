<?php

namespace Tests\Unit;

use App\Contracts\BitacoraAccesos;
use App\Contracts\EmisorTokens;
use App\Contracts\EstrategiaAutenticacion;
use App\Contracts\LimitadorLogin;
use App\Contracts\RefreshTokenRepositorio;
use App\Contracts\UsuarioRepositorio;
use App\Exceptions\Auth\CredencialesInvalidas;
use App\Exceptions\Auth\CuentaBloqueada;
use App\Exceptions\Auth\CuentaDuplicada;
use App\Exceptions\Auth\CuentaSuspendida;
use App\Exceptions\Auth\SesionVencida;
use App\Models\RefreshToken;
use App\Models\User;
use App\Services\AuthService;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Las reglas de AuthService solas, con sus colaboradores simulados: no toca la base de datos.
 * Lo mismo, de punta a punta por HTTP, está en LoginTest, BloqueoLoginTest y RenovacionTokenTest.
 */
class AuthServiceTest extends TestCase
{
    private const IP = '203.0.113.7';

    private const NAVEGADOR = 'Firefox/130';

    private MockInterface&UsuarioRepositorio $usuarios;

    private MockInterface&RefreshTokenRepositorio $refrescos;

    private MockInterface&EmisorTokens $tokens;

    private MockInterface&LimitadorLogin $limitador;

    private MockInterface&BitacoraAccesos $bitacora;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 10:00:00');

        $this->usuarios = Mockery::mock(UsuarioRepositorio::class);
        $this->refrescos = Mockery::mock(RefreshTokenRepositorio::class);
        $this->tokens = Mockery::mock(EmisorTokens::class);
        $this->limitador = Mockery::mock(LimitadorLogin::class);
        $this->bitacora = Mockery::mock(BitacoraAccesos::class);

        $this->tokens->shouldReceive('emitirAcceso')->andReturn('jwt-de-prueba')->byDefault();
        $this->tokens->shouldReceive('duracionSegundos')->andReturn(900)->byDefault();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function servicio(int $diasRefresco = 7): AuthService
    {
        return new AuthService($this->usuarios, $this->refrescos, $this->tokens, $this->limitador, $this->bitacora, $diasRefresco);
    }

    private function usuario(bool $suspendido = false): User
    {
        $usuario = new User;
        $usuario->id = 9;
        $usuario->suspendido_en = $suspendido ? Carbon::now()->subDay() : null;

        return $usuario;
    }

    /** @param  User|CredencialesInvalidas  $resultado  Lo que devuelve (o lanza) autenticar(). */
    private function estrategia(User|CredencialesInvalidas $resultado, ?string $identificador = 'dome@parley.test', string $metodo = 'correo'): MockInterface&EstrategiaAutenticacion
    {
        $estrategia = Mockery::mock(EstrategiaAutenticacion::class);
        $estrategia->shouldReceive('metodo')->andReturn($metodo);
        $estrategia->shouldReceive('identificador')->andReturn($identificador);

        $autenticar = $estrategia->shouldReceive('autenticar');
        $resultado instanceof User ? $autenticar->andReturn($resultado) : $autenticar->andThrow($resultado);

        return $estrategia;
    }

    private function tokenRefresco(bool $revocado = false, bool $vencido = false): RefreshToken
    {
        $token = new RefreshToken;
        $token->user_id = 9;
        $token->expira_en = Carbon::now()->{$vencido ? 'subSecond' : 'addDay'}();
        $token->revocado_en = $revocado ? Carbon::now()->subHour() : null;

        return $token;
    }

    // ---- registrar ----

    public function test_registrar_crea_la_cuenta_con_los_datos_recibidos(): void
    {
        $nuevo = $this->usuario();

        $this->usuarios->shouldReceive('existeEmail')->with('dome@parley.test')->andReturn(false);
        $this->usuarios->shouldReceive('existeNombreUsuario')->with('dome')->andReturn(false);
        $this->usuarios->shouldReceive('crear')->once()->with([
            'nombre' => 'Domínica',
            'nombre_usuario' => 'dome',
            'email' => 'dome@parley.test',
            'password' => 'Parley123',
        ])->andReturn($nuevo);

        $this->assertSame($nuevo, $this->servicio()->registrar('Domínica', 'dome', 'dome@parley.test', 'Parley123'));
    }

    public function test_registrar_rechaza_un_correo_repetido_sin_crear_nada(): void
    {
        $this->usuarios->shouldReceive('existeEmail')->andReturn(true);
        $this->usuarios->shouldNotReceive('existeNombreUsuario', 'crear');

        $this->expectException(CuentaDuplicada::class);
        $this->expectExceptionMessage('correo');

        $this->servicio()->registrar('Domínica', 'dome', 'dome@parley.test', 'Parley123');
    }

    public function test_registrar_rechaza_un_nombre_de_usuario_repetido_sin_crear_nada(): void
    {
        $this->usuarios->shouldReceive('existeEmail')->andReturn(false);
        $this->usuarios->shouldReceive('existeNombreUsuario')->andReturn(true);
        $this->usuarios->shouldNotReceive('crear');

        $this->expectException(CuentaDuplicada::class);
        $this->expectExceptionMessage('nombre de usuario');

        $this->servicio()->registrar('Domínica', 'dome', 'dome@parley.test', 'Parley123');
    }

    public function test_registrar_decide_la_base_si_dos_peticiones_llegan_a_la_vez(): void
    {
        $this->usuarios->shouldReceive('existeEmail', 'existeNombreUsuario')->andReturn(false);
        $this->usuarios->shouldReceive('crear')
            ->andThrow(new UniqueConstraintViolationException('pgsql', 'insert into users', [], new Exception('duplicado')));

        $this->expectException(CuentaDuplicada::class);

        $this->servicio()->registrar('Domínica', 'dome', 'dome@parley.test', 'Parley123');
    }

    // ---- iniciarSesion: lo que sale bien ----

    public function test_iniciar_sesion_entrega_la_sesion_y_guarda_solo_el_hash_del_refresco(): void
    {
        $usuario = $this->usuario();
        $guardado = null;

        $this->limitador->shouldReceive('bloqueadoHasta')->with('dome@parley.test')->andReturn(null);
        $this->limitador->shouldReceive('registrarExito')->once()->with('dome@parley.test', self::IP);
        $this->bitacora->shouldReceive('loginExitoso')->once()->with($usuario, 'correo', self::IP);
        $this->tokens->shouldReceive('emitirAcceso')->once()->with($usuario)->andReturn('jwt-de-prueba');
        $this->refrescos->shouldReceive('guardar')->once()->andReturnUsing(function (...$argumentos) use (&$guardado) {
            $guardado = $argumentos;

            return new RefreshToken;
        });

        $sesion = $this->servicio()->iniciarSesion($this->estrategia($usuario), ['email' => 'dome@parley.test'], self::IP, self::NAVEGADOR);

        $this->assertSame($usuario, $sesion['usuario']);
        $this->assertSame('jwt-de-prueba', $sesion['tokenAcceso']);
        $this->assertSame(900, $sesion['expiraEn']);

        // Aleatorio y largo; en la base solo queda su hash
        $this->assertSame(64, strlen($sesion['tokenRefresco']));
        [$quien, $hash, $vence, $ip, $navegador] = $guardado;
        $this->assertSame($usuario, $quien);
        $this->assertSame(hash('sha256', $sesion['tokenRefresco']), $hash);
        $this->assertNotSame($sesion['tokenRefresco'], $hash);
        $this->assertSame(self::IP, $ip);
        $this->assertSame(self::NAVEGADOR, $navegador);
        $this->assertTrue($vence->equalTo(Carbon::now()->addDays(7)));
    }

    public function test_el_refresco_dura_los_dias_que_dice_la_configuracion(): void
    {
        $vence = null;

        $this->limitador->shouldReceive('bloqueadoHasta')->andReturn(null);
        $this->limitador->shouldReceive('registrarExito');
        $this->bitacora->shouldReceive('loginExitoso');
        $this->refrescos->shouldReceive('guardar')->once()->andReturnUsing(function ($u, $h, $expiraEn) use (&$vence) {
            $vence = $expiraEn;

            return new RefreshToken;
        });

        $this->servicio(diasRefresco: 30)->iniciarSesion($this->estrategia($this->usuario()), [], null, null);

        $this->assertTrue($vence->equalTo(Carbon::now()->addDays(30)));
    }

    public function test_cada_inicio_de_sesion_trae_un_refresco_distinto(): void
    {
        $this->limitador->shouldReceive('bloqueadoHasta')->andReturn(null);
        $this->limitador->shouldReceive('registrarExito');
        $this->bitacora->shouldReceive('loginExitoso');
        $this->refrescos->shouldReceive('guardar')->andReturn(new RefreshToken);

        $servicio = $this->servicio();
        $estrategia = $this->estrategia($this->usuario());

        $primero = $servicio->iniciarSesion($estrategia, [], null, null)['tokenRefresco'];
        $segundo = $servicio->iniciarSesion($estrategia, [], null, null)['tokenRefresco'];

        $this->assertNotSame($primero, $segundo);
    }

    public function test_sin_identificador_no_se_cuentan_intentos_pero_si_se_anota_el_acceso(): void
    {
        // Google no tiene un correo que adivinar: no hay nada que limitar
        $usuario = $this->usuario();

        $this->limitador->shouldNotReceive('bloqueadoHasta', 'registrarFallo', 'registrarExito');
        $this->bitacora->shouldReceive('loginExitoso')->once()->with($usuario, 'google', self::IP);
        $this->refrescos->shouldReceive('guardar')->once()->andReturn(new RefreshToken);

        $sesion = $this->servicio()->iniciarSesion($this->estrategia($usuario, identificador: null, metodo: 'google'), [], self::IP, null);

        $this->assertSame($usuario, $sesion['usuario']);
    }

    // ---- iniciarSesion: lo que sale mal ----

    public function test_un_correo_bloqueado_no_llega_ni_a_revisar_la_contrasena(): void
    {
        $hasta = Carbon::now()->addMinutes(9);

        $this->limitador->shouldReceive('bloqueadoHasta')->with('dome@parley.test')->andReturn($hasta);
        $this->limitador->shouldNotReceive('registrarFallo', 'registrarExito');
        $this->bitacora->shouldNotReceive('loginExitoso', 'loginFallido', 'loginBloqueado');
        $this->refrescos->shouldNotReceive('guardar');
        $this->tokens->shouldNotReceive('emitirAcceso');

        $estrategia = Mockery::mock(EstrategiaAutenticacion::class);
        $estrategia->shouldReceive('identificador')->andReturn('dome@parley.test');
        $estrategia->shouldNotReceive('autenticar');

        try {
            $this->servicio()->iniciarSesion($estrategia, [], self::IP, null);
            $this->fail('Dejó entrar a un correo bloqueado.');
        } catch (CuentaBloqueada $bloqueo) {
            $this->assertSame(540, $bloqueo->getHeaders()['Retry-After'], 'Dice cuántos segundos faltan.');
            $this->assertStringContainsString('9 minutos', $bloqueo->getMessage());
        }
    }

    public function test_una_clave_mala_se_anota_se_cuenta_y_se_relanza_el_mismo_error(): void
    {
        $error = new CredencialesInvalidas;

        $this->limitador->shouldReceive('bloqueadoHasta')->with('dome@parley.test')->twice()->andReturn(null);
        $this->limitador->shouldReceive('registrarFallo')->once()->with('dome@parley.test', self::IP);
        $this->limitador->shouldNotReceive('registrarExito');
        $this->bitacora->shouldReceive('loginFallido')->once()->with('dome@parley.test', 'credenciales', self::IP);
        $this->bitacora->shouldNotReceive('loginBloqueado', 'loginExitoso');
        $this->refrescos->shouldNotReceive('guardar');

        try {
            $this->servicio()->iniciarSesion($this->estrategia($error), [], self::IP, null);
            $this->fail('Dejó entrar con credenciales inválidas.');
        } catch (CredencialesInvalidas $lanzado) {
            $this->assertSame($error, $lanzado);
        }
    }

    public function test_el_fallo_que_completa_el_limite_responde_con_el_bloqueo_y_no_con_el_401(): void
    {
        $hasta = Carbon::now()->addMinutes(15);

        // Antes del fallo todavía se podía intentar; después del quinto, ya no
        $this->limitador->shouldReceive('bloqueadoHasta')->with('dome@parley.test')->andReturn(null, $hasta);
        $this->limitador->shouldReceive('registrarFallo')->once();
        $this->bitacora->shouldReceive('loginFallido')->once();
        $this->bitacora->shouldReceive('loginBloqueado')->once()->with('dome@parley.test', $hasta, self::IP);

        try {
            $this->servicio()->iniciarSesion($this->estrategia(new CredencialesInvalidas), [], self::IP, null);
            $this->fail('Respondió 401 en el intento que bloquea la cuenta.');
        } catch (CuentaBloqueada $bloqueo) {
            $this->assertSame(900, $bloqueo->getHeaders()['Retry-After']);
        }
    }

    public function test_un_fallo_sin_identificador_se_anota_pero_no_bloquea(): void
    {
        $error = new CredencialesInvalidas('Google no confirmó el correo.');

        $this->limitador->shouldNotReceive('bloqueadoHasta', 'registrarFallo');
        $this->bitacora->shouldReceive('loginFallido')->once()->with(null, 'credenciales', self::IP);
        $this->bitacora->shouldNotReceive('loginBloqueado');

        $this->expectExceptionObject($error);

        $this->servicio()->iniciarSesion($this->estrategia($error, identificador: null, metodo: 'google'), [], self::IP, null);
    }

    public function test_una_cuenta_suspendida_no_entra_aunque_la_clave_sea_buena_ni_cuenta_como_fallo(): void
    {
        $suspendida = $this->usuario(suspendido: true);

        $this->limitador->shouldReceive('bloqueadoHasta')->andReturn(null);
        $this->limitador->shouldNotReceive('registrarFallo', 'registrarExito');
        $this->bitacora->shouldReceive('loginFallido')->once()->with('dome@parley.test', 'cuenta_suspendida', self::IP, $suspendida);
        $this->bitacora->shouldNotReceive('loginExitoso');
        $this->refrescos->shouldNotReceive('guardar');
        $this->tokens->shouldNotReceive('emitirAcceso');

        $this->expectException(CuentaSuspendida::class);

        $this->servicio()->iniciarSesion($this->estrategia($suspendida), [], self::IP, null);
    }

    // ---- renovar ----

    public function test_renovar_cambia_el_refresco_por_uno_nuevo(): void
    {
        $usuario = $this->usuario();
        $hashViejo = hash('sha256', 'refresco-viejo');
        $hashNuevo = null;

        $this->refrescos->shouldReceive('buscarPorHash')->with($hashViejo)->andReturn($this->tokenRefresco());
        $this->usuarios->shouldReceive('buscarPorId')->with(9)->andReturn($usuario);
        $this->refrescos->shouldReceive('rotar')->once()->andReturnUsing(function ($actual, $nuevo, $vence, $ip, $navegador) use ($hashViejo, &$hashNuevo) {
            $this->assertSame($hashViejo, $actual);
            $this->assertTrue($vence->equalTo(Carbon::now()->addDays(7)));
            $this->assertSame(self::IP, $ip);
            $this->assertSame(self::NAVEGADOR, $navegador);
            $hashNuevo = $nuevo;

            return new RefreshToken;
        });

        $sesion = $this->servicio()->renovar('refresco-viejo', self::IP, self::NAVEGADOR);

        $this->assertSame($usuario, $sesion['usuario']);
        $this->assertSame('jwt-de-prueba', $sesion['tokenAcceso']);
        $this->assertSame(900, $sesion['expiraEn']);
        $this->assertNotSame('refresco-viejo', $sesion['tokenRefresco']);
        $this->assertSame(hash('sha256', $sesion['tokenRefresco']), $hashNuevo, 'Se guarda el hash del token que se entrega.');
    }

    public function test_renovar_busca_por_el_hash_y_nunca_por_el_token_en_claro(): void
    {
        $this->refrescos->shouldReceive('buscarPorHash')->once()->with(hash('sha256', 'abc'))->andReturn(null);

        $this->expectException(SesionVencida::class);

        $this->servicio()->renovar('abc', null, null);
    }

    public function test_renovar_rechaza_un_token_que_no_existe(): void
    {
        $this->refrescos->shouldReceive('buscarPorHash')->andReturn(null);
        $this->refrescos->shouldNotReceive('rotar');

        $this->expectException(SesionVencida::class);

        $this->servicio()->renovar('desconocido', null, null);
    }

    public function test_renovar_rechaza_un_token_revocado_o_vencido(): void
    {
        $this->refrescos->shouldNotReceive('rotar', 'revocar');

        foreach ([$this->tokenRefresco(revocado: true), $this->tokenRefresco(vencido: true)] as $token) {
            $this->refrescos->shouldReceive('buscarPorHash')->once()->andReturn($token);

            try {
                $this->servicio()->renovar('x', null, null);
                $this->fail('Renovó con un token que ya no sirve.');
            } catch (SesionVencida) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_renovar_rechaza_si_el_usuario_ya_no_existe(): void
    {
        $this->refrescos->shouldReceive('buscarPorHash')->andReturn($this->tokenRefresco());
        $this->usuarios->shouldReceive('buscarPorId')->with(9)->andReturn(null);
        $this->refrescos->shouldNotReceive('rotar');

        $this->expectException(SesionVencida::class);

        $this->servicio()->renovar('x', null, null);
    }

    public function test_renovar_con_cuenta_suspendida_revoca_el_token_y_no_entrega_otro(): void
    {
        $this->refrescos->shouldReceive('buscarPorHash')->andReturn($this->tokenRefresco());
        $this->usuarios->shouldReceive('buscarPorId')->andReturn($this->usuario(suspendido: true));
        $this->refrescos->shouldReceive('revocar')->once()->with(hash('sha256', 'x'))->andReturn(true);
        $this->refrescos->shouldNotReceive('rotar');
        $this->tokens->shouldNotReceive('emitirAcceso');

        $this->expectException(CuentaSuspendida::class);

        $this->servicio()->renovar('x', null, null);
    }

    public function test_renovar_pierde_la_carrera_si_otro_pedido_uso_el_token_primero(): void
    {
        $this->refrescos->shouldReceive('buscarPorHash')->andReturn($this->tokenRefresco());
        $this->usuarios->shouldReceive('buscarPorId')->andReturn($this->usuario());
        $this->refrescos->shouldReceive('rotar')->once()->andReturn(null);
        $this->tokens->shouldNotReceive('emitirAcceso');

        $this->expectException(SesionVencida::class);

        $this->servicio()->renovar('x', null, null);
    }

    // ---- cerrarSesion ----

    public function test_cerrar_sesion_revoca_por_el_hash(): void
    {
        $this->refrescos->shouldReceive('revocar')->once()->with(hash('sha256', 'mi-refresco'))->andReturn(true);

        $this->servicio()->cerrarSesion('mi-refresco');
    }

    public function test_cerrar_sesion_no_falla_si_el_token_no_existia_o_ya_estaba_revocado(): void
    {
        $this->refrescos->shouldReceive('revocar')->twice()->andReturn(false);

        $servicio = $this->servicio();
        $servicio->cerrarSesion('desconocido');
        $servicio->cerrarSesion('desconocido');

        $this->addToAssertionCount(1);
    }
}
