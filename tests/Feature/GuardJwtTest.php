<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuardJwtTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);

        // Ruta que solo existe en la prueba, protegida como cualquier endpoint de la API
        Route::middleware(['api', 'auth:jwt'])
            ->get('/api/_prueba/yo', fn (Request $request) => ['id' => $request->user()->id]);
    }

    private function token(User $usuario): string
    {
        return $this->app->make(EmisorTokens::class)->emitirAcceso($usuario);
    }

    public function test_con_un_token_valido_identifica_al_usuario(): void
    {
        $usuario = User::factory()->create();

        $this->withToken($this->token($usuario))
            ->getJson('/api/_prueba/yo')
            ->assertOk()
            ->assertExactJson(['id' => $usuario->id]);
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/_prueba/yo')->assertUnauthorized();
    }

    public function test_sin_la_cabecera_accept_tambien_responde_401(): void
    {
        $this->get('/api/_prueba/yo')->assertUnauthorized();
    }

    public function test_con_un_token_vencido_responde_401(): void
    {
        $token = $this->token(User::factory()->create());

        $this->travel(16)->minutes();

        $this->withToken($token)->getJson('/api/_prueba/yo')->assertUnauthorized();
    }

    public function test_con_una_firma_de_otra_clave_responde_401(): void
    {
        $token = $this->token(User::factory()->create());

        config(['jwt.secret' => Str::random(64)]);

        $this->withToken($token)->getJson('/api/_prueba/yo')->assertUnauthorized();
    }

    public function test_con_un_token_mal_formado_responde_401(): void
    {
        $this->withToken('esto-no-es-un-jwt')->getJson('/api/_prueba/yo')->assertUnauthorized();
    }

    public function test_si_el_usuario_ya_no_existe_responde_401(): void
    {
        $usuario = User::factory()->create();
        $token = $this->token($usuario);
        $usuario->delete();

        $this->withToken($token)->getJson('/api/_prueba/yo')->assertUnauthorized();
    }

    public function test_una_cuenta_suspendida_responde_401(): void
    {
        $token = $this->token(User::factory()->suspendido()->create());

        $this->withToken($token)->getJson('/api/_prueba/yo')->assertUnauthorized();
    }
}
