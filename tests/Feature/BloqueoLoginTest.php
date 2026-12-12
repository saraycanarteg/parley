<?php

namespace Tests\Feature;

use App\Models\EventoSistema;
use App\Models\IntentoLogin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BloqueoLoginTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'ana@parley.test';

    private const EMAIL_AJENO = 'nadie@parley.test';

    private const IP = '127.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        $this->freezeSecond();
    }

    private function usuario(string $email = self::EMAIL): User
    {
        return User::factory()->create(['email' => $email]);
    }

    /** La contraseña de la factory es Parley123. */
    private function entrar(string $email = self::EMAIL, string $password = 'Parley123')
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'password' => $password]);
    }

    private function fallar(int $veces, string $email = self::EMAIL): void
    {
        for ($i = 0; $i < $veces; $i++) {
            $this->entrar($email, 'Incorrecta1');
        }
    }

    public function test_los_primeros_cuatro_fallos_responden_401(): void
    {
        $this->usuario();

        for ($i = 0; $i < 4; $i++) {
            $this->entrar(password: 'Incorrecta1')->assertUnauthorized();
        }

        $this->entrar()->assertOk();
    }

    public function test_el_quinto_fallo_bloquea_y_dice_cuanto_falta(): void
    {
        $this->usuario();
        $this->fallar(4);

        $this->entrar(password: 'Incorrecta1')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '900')
            ->assertJson(['message' => 'Demasiados intentos fallidos. Intenta de nuevo en 15 minutos.']);
    }

    public function test_bloqueado_no_entra_ni_con_la_clave_correcta(): void
    {
        $this->usuario();
        $this->fallar(5);

        $this->entrar()->assertStatus(429);
        $this->assertDatabaseCount('refresh_tokens', 0);
    }

    public function test_el_aviso_baja_con_el_tiempo(): void
    {
        $this->usuario();
        $this->fallar(5);

        $this->travel(10)->minutes();
        $this->entrar()
            ->assertStatus(429)
            ->assertHeader('Retry-After', '300')
            ->assertJson(['message' => 'Demasiados intentos fallidos. Intenta de nuevo en 5 minutos.']);

        $this->travel(4)->minutes();
        $this->travel(30)->seconds();
        $this->entrar()->assertJson(['message' => 'Demasiados intentos fallidos. Intenta de nuevo en 1 minuto.']);
    }

    public function test_pasados_15_minutos_vuelve_a_entrar(): void
    {
        $this->usuario();
        $this->fallar(5);

        $this->travel(14)->minutes();
        $this->entrar()->assertStatus(429);

        $this->travel(1)->minutes();
        $this->entrar()->assertOk();
    }

    public function test_el_bloqueo_se_cuenta_desde_el_quinto_fallo(): void
    {
        $this->usuario();

        // Cuatro fallos y el quinto 9 minutos después: aún caben en los 10 minutos
        $this->fallar(4);
        $this->travel(9)->minutes();
        $this->fallar(1);

        $this->travel(14)->minutes(); // 14 min después del quinto fallo
        $this->entrar()->assertStatus(429);

        $this->travel(1)->minutes();
        $this->entrar()->assertOk();
    }

    public function test_los_intentos_bloqueados_no_alargan_el_bloqueo(): void
    {
        $this->usuario();
        $this->fallar(5);

        $this->travel(10)->minutes();
        $this->fallar(3); // rechazados con 429: no se anotan como fallos
        $this->assertSame(5, IntentoLogin::where('exitoso', false)->count());

        $this->travel(5)->minutes();
        $this->entrar()->assertOk();
    }

    public function test_cinco_fallos_repartidos_en_mas_de_10_minutos_no_bloquean(): void
    {
        $this->usuario();

        $this->fallar(1);
        $this->travel(3)->minutes();
        $this->fallar(1);
        $this->travel(3)->minutes();
        $this->fallar(1);
        $this->travel(3)->minutes();
        $this->fallar(1);
        $this->travel(2)->minutes(); // el primero ya quedó a 11 minutos
        $this->fallar(1);

        $this->entrar()->assertOk();
    }

    public function test_el_quinto_fallo_dentro_de_la_ventana_si_bloquea_aunque_el_primero_sea_viejo(): void
    {
        $this->usuario();

        $this->fallar(1);
        $this->travel(11)->minutes(); // el primero sale de la ventana
        $this->fallar(4); // y estos cuatro más el nuevo ya suman cinco dentro de 10 minutos
        $this->entrar(password: 'Incorrecta1')->assertStatus(429);
    }

    public function test_un_inicio_de_sesion_exitoso_reinicia_la_cuenta(): void
    {
        $this->usuario();

        $this->fallar(4);
        $this->entrar()->assertOk();
        $this->fallar(4);

        $this->entrar()->assertOk();
    }

    public function test_el_bloqueo_es_por_correo_y_no_afecta_a_los_demas(): void
    {
        $this->usuario();
        $this->usuario('beto@parley.test');

        $this->fallar(5);

        $this->entrar()->assertStatus(429);
        $this->entrar('beto@parley.test')->assertOk();
    }

    public function test_un_correo_que_no_existe_se_bloquea_igual(): void
    {
        $this->fallar(5, self::EMAIL_AJENO);

        $this->entrar(self::EMAIL_AJENO)->assertStatus(429);
    }

    public function test_el_correo_no_distingue_mayusculas(): void
    {
        $this->usuario();

        $this->fallar(3);
        $this->fallar(2, 'ANA@Parley.Test');

        $this->entrar()->assertStatus(429);
    }

    public function test_una_peticion_invalida_no_cuenta_como_intento(): void
    {
        $this->usuario();

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/auth/login', ['email' => self::EMAIL])->assertUnprocessable();
        }

        $this->entrar()->assertOk();
        $this->assertDatabaseCount('intentos_login', 1);
    }

    public function test_guarda_cada_intento_con_su_ip(): void
    {
        $this->usuario();

        $this->fallar(1);
        $this->entrar();

        $this->assertDatabaseHas('intentos_login', ['identificador' => self::EMAIL, 'exitoso' => false, 'ip' => self::IP]);
        $this->assertDatabaseHas('intentos_login', ['identificador' => self::EMAIL, 'exitoso' => true, 'ip' => self::IP]);
    }

    public function test_una_cuenta_suspendida_no_cuenta_para_el_bloqueo(): void
    {
        User::factory()->suspendido()->create(['email' => self::EMAIL]);

        for ($i = 0; $i < 6; $i++) {
            $this->entrar()->assertForbidden();
        }

        $this->assertDatabaseCount('intentos_login', 0);
    }

    public function test_el_inicio_de_sesion_exitoso_queda_en_la_bitacora(): void
    {
        $usuario = $this->usuario();

        $this->entrar();

        $evento = EventoSistema::where('tipo', 'login.exitoso')->sole();
        $this->assertSame('INFO', $evento->nivel->value);
        $this->assertSame($usuario->id, $evento->user_id);
        $this->assertSame(self::IP, $evento->ip);
        $this->assertSame(['metodo' => 'correo'], $evento->datos);
    }

    public function test_cada_fallo_queda_en_la_bitacora_con_el_correo_que_se_intento(): void
    {
        $this->fallar(2, self::EMAIL_AJENO);

        $eventos = EventoSistema::where('tipo', 'login.fallido')->get();
        $this->assertCount(2, $eventos);
        $this->assertSame('ADVERTENCIA', $eventos[0]->nivel->value);
        // jsonb no conserva el orden de las claves
        $this->assertEquals(['identificador' => self::EMAIL_AJENO, 'motivo' => 'credenciales'], $eventos[0]->datos);
        $this->assertNull($eventos[0]->user_id);
    }

    public function test_el_bloqueo_se_anota_una_sola_vez(): void
    {
        $this->usuario();
        $this->fallar(5);
        $this->entrar();
        $this->entrar();

        $evento = EventoSistema::where('tipo', 'login.bloqueado')->sole();
        $this->assertSame('ERROR', $evento->nivel->value);
        $this->assertSame(self::EMAIL, $evento->datos['identificador']);
        $this->assertSame(now()->addMinutes(15)->toIso8601String(), $evento->datos['hasta']);
    }

    public function test_una_cuenta_suspendida_queda_en_la_bitacora_como_fallida(): void
    {
        $usuario = User::factory()->suspendido()->create(['email' => self::EMAIL]);

        $this->entrar()->assertForbidden();

        $evento = EventoSistema::where('tipo', 'login.fallido')->sole();
        $this->assertSame($usuario->id, $evento->user_id);
        $this->assertSame('cuenta_suspendida', $evento->datos['motivo']);
    }
}
