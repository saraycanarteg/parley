<?php

namespace Tests\Unit;

use App\Models\RefreshToken;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RefreshTokenTest extends TestCase
{
    private const VENCIMIENTO = '2026-12-18 10:00:00';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function token(string $expiraEn, ?string $revocadoEn = null): RefreshToken
    {
        $token = new RefreshToken;
        $token->expira_en = Carbon::parse($expiraEn);
        $token->revocado_en = $revocadoEn === null ? null : Carbon::parse($revocadoEn);

        return $token;
    }

    public function test_un_token_sin_revocar_y_sin_vencer_esta_vigente(): void
    {
        $this->assertTrue($this->token(self::VENCIMIENTO)->estaVigente());
    }

    public function test_un_token_revocado_ya_no_esta_vigente_aunque_no_haya_vencido(): void
    {
        $this->assertFalse($this->token(self::VENCIMIENTO, '2026-12-11 09:00:00')->estaVigente());
    }

    public function test_un_token_vencido_ya_no_esta_vigente(): void
    {
        $this->assertFalse($this->token('2026-12-11 09:59:59')->estaVigente());
    }

    public function test_en_el_segundo_exacto_de_su_vencimiento_ya_no_esta_vigente(): void
    {
        $this->assertFalse($this->token('2026-12-11 10:00:00')->estaVigente());
    }

    public function test_el_hash_no_sale_cuando_se_convierte_a_arreglo(): void
    {
        $token = $this->token(self::VENCIMIENTO);
        $token->token_hash = hash('sha256', 'secreto');

        $this->assertArrayNotHasKey('token_hash', $token->toArray());
    }
}
