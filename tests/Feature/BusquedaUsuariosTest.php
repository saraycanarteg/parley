<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusquedaUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private User $yo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->yo = $this->usuario('xq.yo', 'yo@buscar.test');
    }

    private function usuario(string $nombreUsuario, ?string $email = null): User
    {
        return User::factory()->create([
            'nombre_usuario' => $nombreUsuario,
            'email' => $email ?? "{$nombreUsuario}@parley.test",
        ]);
    }

    /** @return array<int, string> nombres de usuario encontrados */
    private function buscar(string $texto): array
    {
        return $this->actingAs($this->yo, 'jwt')
            ->getJson('/api/usuarios?q='.urlencode($texto))
            ->assertOk()
            ->json('*.nombreUsuario');
    }

    public function test_encuentra_por_nombre_de_usuario_sin_distinguir_mayusculas(): void
    {
        $this->usuario('xq.ana');
        $this->usuario('xq.beto');

        $this->assertSame(['xq.ana'], $this->buscar('XQ.AN'));
    }

    public function test_encuentra_por_correo(): void
    {
        $this->usuario('carla', 'carla.mora@buscar.test');

        $this->assertSame(['carla'], $this->buscar('mora@buscar'));
    }

    public function test_no_incluye_a_quien_busca_ni_a_los_suspendidos(): void
    {
        $this->usuario('xq.ana');
        User::factory()->suspendido()->create(['nombre_usuario' => 'xq.suspendido']);

        $this->assertSame(['xq.ana'], $this->buscar('xq.'));
    }

    public function test_devuelve_como_maximo_20_en_orden(): void
    {
        foreach (range(25, 1) as $n) {
            $this->usuario(sprintf('xq.%02d', $n));
        }

        $encontrados = $this->buscar('xq.');

        $this->assertCount(20, $encontrados);
        $this->assertSame('xq.01', $encontrados[0]);
        $this->assertSame('xq.20', $encontrados[19]);
    }

    public function test_los_comodines_se_buscan_como_texto(): void
    {
        $this->usuario('xq_ana');
        $this->usuario('xqzana');

        $this->assertSame(['xq_ana'], $this->buscar('xq_'));
        $this->assertSame([], $this->buscar('%%'));
    }

    public function test_solo_entrega_datos_publicos(): void
    {
        $ana = $this->usuario('xq.ana');

        $this->actingAs($this->yo, 'jwt')
            ->getJson('/api/usuarios?q=xq.ana')
            ->assertExactJson([[
                'id' => $ana->id,
                'nombre' => $ana->nombre,
                'nombreUsuario' => 'xq.ana',
                'colorAvatar' => $ana->color_avatar->value,
                'fotoUrl' => null,
            ]]);
    }

    public function test_funciona_con_un_token_real(): void
    {
        config(['jwt.secret' => Str::random(64)]);
        $this->usuario('xq.ana');

        $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($this->yo))
            ->getJson('/api/usuarios?q=xq.ana')
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/usuarios?q=ana')->assertUnauthorized();
    }

    public function test_pide_al_menos_dos_caracteres(): void
    {
        foreach (['/api/usuarios', '/api/usuarios?q=a'] as $url) {
            $this->actingAs($this->yo, 'jwt')->getJson($url)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('q', 'errores');
        }
    }
}
