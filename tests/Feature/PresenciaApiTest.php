<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Contracts\SesionWsRepositorio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class PresenciaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
    }

    private function comoUsuario(): static
    {
        $usuario = User::factory()->create();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/presencia?ids=1')->assertUnauthorized();
    }

    public function test_devuelve_si_cada_usuario_esta_en_linea_y_su_ultima_conexion(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $nunca = User::factory()->create();

        $sesiones = $this->app->make(SesionWsRepositorio::class);
        $sesiones->registrarCambios([$ana->id, $beto->id], [], Carbon::parse('2026-12-10 08:00:00'));
        $sesiones->registrarCambios([], [$beto->id], Carbon::parse('2026-12-10 08:30:00'));

        $this->comoUsuario()
            ->getJson("/api/presencia?ids={$ana->id},{$beto->id},{$nunca->id}")
            ->assertOk()
            ->assertExactJson([
                ['usuarioId' => $ana->id, 'enLinea' => true, 'ultimaConexion' => '2026-12-10T08:00:00Z'],
                ['usuarioId' => $beto->id, 'enLinea' => false, 'ultimaConexion' => '2026-12-10T08:30:00Z'],
                ['usuarioId' => $nunca->id, 'enLinea' => false, 'ultimaConexion' => null],
            ]);
    }

    public function test_los_ids_que_no_existen_no_aparecen(): void
    {
        $this->comoUsuario()->getJson('/api/presencia?ids=999999')->assertOk()->assertExactJson([]);
    }

    public function test_rechaza_ids_mal_escritos(): void
    {
        $this->comoUsuario()->getJson('/api/presencia?ids=1,dos')->assertUnprocessable()->assertJsonValidationErrors('ids', 'errores');
        $this->comoUsuario()->getJson('/api/presencia')->assertUnprocessable()->assertJsonValidationErrors('ids', 'errores');
    }

    public function test_acepta_como_maximo_100_usuarios(): void
    {
        $this->comoUsuario()->getJson('/api/presencia?ids='.implode(',', range(1, 100)))->assertOk();
        $this->comoUsuario()->getJson('/api/presencia?ids='.implode(',', range(1, 101)))->assertUnprocessable();
    }
}
