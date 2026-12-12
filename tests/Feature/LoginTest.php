<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
    }

    private function usuario(array $datos = []): User
    {
        return User::factory()->create($datos + ['email' => 'ana@parley.test']);
    }

    /** La contraseña de la factory es Parley123. */
    private function entrar(string $email = 'ana@parley.test', string $password = 'Parley123')
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'password' => $password]);
    }

    public function test_entrega_los_tokens_y_los_datos_del_usuario(): void
    {
        $usuario = $this->usuario();

        $respuesta = $this->entrar()
            ->assertOk()
            ->assertJson(['tipo' => 'Bearer', 'expiraEn' => 900, 'usuario' => ['id' => $usuario->id, 'email' => 'ana@parley.test']])
            ->assertJsonStructure(['tokenAcceso', 'tokenRefresco'])
            ->assertJsonMissingPath('usuario.password');

        $datos = $this->app->make(EmisorTokens::class)->validar($respuesta->json('tokenAcceso'));
        $this->assertSame($usuario->id, $datos['sub']);
    }

    public function test_del_token_de_refresco_solo_se_guarda_el_hash(): void
    {
        $this->freezeSecond();
        $usuario = $this->usuario();

        $token = $this->withHeader('User-Agent', str_repeat('n', 400))->entrar()->json('tokenRefresco');

        $guardado = RefreshToken::sole();
        $this->assertSame($usuario->id, $guardado->user_id);
        $this->assertSame(hash('sha256', $token), $guardado->token_hash);
        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => $token]);
        $this->assertTrue($guardado->expira_en->equalTo(now()->addDays(7)));
        $this->assertSame('127.0.0.1', $guardado->ip);
        $this->assertSame(255, strlen($guardado->user_agent));
    }

    public function test_cada_inicio_de_sesion_tiene_su_propio_token_de_refresco(): void
    {
        $this->usuario();

        $this->assertNotSame($this->entrar()->json('tokenRefresco'), $this->entrar()->json('tokenRefresco'));
        $this->assertDatabaseCount('refresh_tokens', 2);
    }

    public function test_el_correo_no_distingue_mayusculas(): void
    {
        $this->usuario();

        $this->entrar('ANA@Parley.Test')->assertOk();
    }

    public function test_con_la_clave_equivocada_responde_401(): void
    {
        $this->usuario();

        $this->entrar(password: 'Otra12345')
            ->assertUnauthorized()
            ->assertJson(['mensaje' => 'Correo o contraseña incorrectos.']);

        $this->assertDatabaseCount('refresh_tokens', 0);
    }

    public function test_con_un_correo_que_no_existe_responde_lo_mismo(): void
    {
        $this->entrar('nadie@parley.test')
            ->assertUnauthorized()
            ->assertJson(['mensaje' => 'Correo o contraseña incorrectos.']);
    }

    public function test_una_cuenta_sin_contrasena_no_entra_con_correo(): void
    {
        $this->usuario(['password' => null, 'google_id' => 'google-123']);

        $this->entrar()->assertUnauthorized();
    }

    public function test_rechaza_una_cuenta_suspendida(): void
    {
        User::factory()->suspendido()->create(['email' => 'ana@parley.test']);

        $this->entrar()
            ->assertForbidden()
            ->assertJson(['mensaje' => 'La cuenta está suspendida.']);

        $this->assertDatabaseCount('refresh_tokens', 0);
    }

    public function test_sin_la_clave_correcta_no_revela_la_suspension(): void
    {
        User::factory()->suspendido()->create(['email' => 'ana@parley.test']);

        $this->entrar(password: 'Otra12345')->assertUnauthorized();
    }

    public function test_valida_los_campos(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'no-es-correo'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password'], 'errores');
    }
}
