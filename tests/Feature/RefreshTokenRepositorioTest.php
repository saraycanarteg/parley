<?php

namespace Tests\Feature;

use App\Contracts\RefreshTokenRepositorio;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * El repositorio solo contra la base real. AuthService ya descarta los tokens que no sirven antes
 * de rotar; aquí se comprueba que la base también lo impide si dos pedidos llegan a la vez.
 */
class RefreshTokenRepositorioTest extends TestCase
{
    use RefreshDatabase;

    private RefreshTokenRepositorio $repositorio;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 10:00:00');
        $this->repositorio = $this->app->make(RefreshTokenRepositorio::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function guardar(string $hash = 'hash-1', string $vence = '+7 days'): RefreshToken
    {
        return $this->repositorio->guardar(User::factory()->create(), $hash, Carbon::parse($vence), '203.0.113.7', 'Firefox');
    }

    public function test_guarda_el_hash_la_ip_y_el_navegador(): void
    {
        $token = $this->guardar();

        $this->assertDatabaseHas('refresh_tokens', [
            'id' => $token->id,
            'token_hash' => 'hash-1',
            'ip' => '203.0.113.7',
            'user_agent' => 'Firefox',
            'revocado_en' => null,
        ]);
        $this->assertTrue($token->estaVigente());
    }

    public function test_el_token_sabe_de_quien_es(): void
    {
        $token = $this->guardar();

        $this->assertInstanceOf(BelongsTo::class, $token->usuario());
        $this->assertTrue($token->usuario->is(User::first()));
    }

    public function test_rotar_revoca_el_actual_y_lo_encadena_con_el_nuevo(): void
    {
        $actual = $this->guardar();

        $nuevo = $this->repositorio->rotar('hash-1', 'hash-2', Carbon::now()->addDays(7), null, null);

        $this->assertSame('hash-2', $nuevo->token_hash);
        $this->assertSame($actual->user_id, $nuevo->user_id);
        $this->assertNotNull($actual->fresh()->revocado_en);
        $this->assertSame($nuevo->id, $actual->fresh()->reemplazado_por_id);
    }

    public function test_el_segundo_pedido_con_el_mismo_token_no_consigue_rotarlo(): void
    {
        $this->guardar();

        $this->assertNotNull($this->repositorio->rotar('hash-1', 'hash-2', Carbon::now()->addDays(7), null, null));
        $this->assertNull($this->repositorio->rotar('hash-1', 'hash-3', Carbon::now()->addDays(7), null, null));

        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => 'hash-3']);
        $this->assertSame(2, RefreshToken::count());
    }

    public function test_no_rota_un_token_desconocido_vencido_o_revocado(): void
    {
        $this->guardar('vencido', '-1 second');
        $this->guardar('revocado');
        $this->repositorio->revocar('revocado');

        foreach (['desconocido', 'vencido', 'revocado'] as $hash) {
            $this->assertNull($this->repositorio->rotar($hash, 'hash-nuevo', Carbon::now()->addDays(7), null, null), $hash);
        }

        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => 'hash-nuevo']);
    }

    public function test_revocar_dice_si_habia_algo_que_revocar(): void
    {
        $this->guardar();

        $this->assertTrue($this->repositorio->revocar('hash-1'));
        $this->assertFalse($this->repositorio->revocar('hash-1'), 'Ya estaba revocado.');
        $this->assertFalse($this->repositorio->revocar('desconocido'));
    }

    public function test_buscar_por_hash_devuelve_el_token_aunque_ya_no_sirva(): void
    {
        $this->guardar();
        $this->repositorio->revocar('hash-1');

        $this->assertFalse($this->repositorio->buscarPorHash('hash-1')->estaVigente());
        $this->assertNull($this->repositorio->buscarPorHash('otro'));
    }
}
