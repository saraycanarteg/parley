<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class UltimaConexionComponenteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function texto(bool $enLinea, ?string $ultimaConexion): string
    {
        return trim(strip_tags((string) $this->blade(
            '<x-ultima-conexion :usuario-id="5" :en-linea="$enLinea" :ultima-conexion="$ultima" />',
            ['enLinea' => $enLinea, 'ultima' => $ultimaConexion],
        )));
    }

    public function test_muestra_en_linea(): void
    {
        $this->assertSame('en línea', $this->texto(true, '2026-12-10 11:00:00'));
    }

    public function test_muestra_hace_cuanto_se_conecto(): void
    {
        $this->assertSame('últ. vez hace un momento', $this->texto(false, '2026-12-10 11:59:30'));
        $this->assertSame('últ. vez hace 5 min', $this->texto(false, '2026-12-10 11:55:00'));
        $this->assertSame('últ. vez hace 3 h', $this->texto(false, '2026-12-10 09:00:00'));
        $this->assertSame('últ. vez hace 1 día', $this->texto(false, '2026-12-09 10:00:00'));
        $this->assertSame('últ. vez hace 4 días', $this->texto(false, '2026-12-06 12:00:00'));
    }

    public function test_sin_datos_no_muestra_texto(): void
    {
        $this->assertSame('', $this->texto(false, null));
    }

    public function test_deja_los_atributos_para_actualizarse_en_vivo(): void
    {
        $this->blade('<x-ultima-conexion :usuario-id="5" ultima-conexion="2026-12-10 11:55:00" />')
            ->assertSee('data-ultima-conexion-de="5"', false)
            ->assertSee('data-ultima-conexion="2026-12-10T11:55:00Z"', false);
    }
}
