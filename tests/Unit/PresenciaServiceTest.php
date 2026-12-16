<?php

namespace Tests\Unit;

use App\Contracts\FuentePresencia;
use App\Contracts\SesionWsRepositorio;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use App\Services\PresenciaService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Mockery;
use PHPUnit\Framework\TestCase;

class PresenciaServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        Carbon::setTestNow();
    }

    /** @param  list<int>  $conectadosEnReverb */
    private function fuente(array $conectadosEnReverb): FuentePresencia
    {
        $fuente = Mockery::mock(FuentePresencia::class);
        $fuente->shouldReceive('usuariosConectados')->andReturn($conectadosEnReverb);

        return $fuente;
    }

    public function test_registra_quien_entro_y_quien_salio(): void
    {
        Carbon::setTestNow('2026-12-10 10:00:00');

        $sesiones = Mockery::mock(SesionWsRepositorio::class);
        $sesiones->shouldReceive('idsEnLinea')->andReturn([1, 2]);
        $sesiones->shouldReceive('registrarCambios')->once()->with(
            [3],
            [1],
            Mockery::on(fn (CarbonInterface $momento) => $momento->equalTo(Carbon::parse('2026-12-10 10:00:00'))),
        );

        $cambios = (new PresenciaService($this->fuente([2, 3]), $sesiones))->sincronizar();

        $this->assertSame(['conectados' => [3], 'desconectados' => [1]], $cambios);
    }

    public function test_sin_cambios_no_hay_conectados_ni_desconectados(): void
    {
        $sesiones = Mockery::mock(SesionWsRepositorio::class);
        $sesiones->shouldReceive('idsEnLinea')->andReturn([4, 5]);
        $sesiones->shouldReceive('registrarCambios')->once()->with([], [], Mockery::any());

        $cambios = (new PresenciaService($this->fuente([5, 4]), $sesiones))->sincronizar();

        $this->assertSame(['conectados' => [], 'desconectados' => []], $cambios);
    }

    public function test_si_reverb_no_responde_no_desconecta_a_nadie(): void
    {
        $fuente = Mockery::mock(FuentePresencia::class);
        $fuente->shouldReceive('usuariosConectados')->andThrow(new PresenciaNoDisponible);

        $sesiones = Mockery::mock(SesionWsRepositorio::class);
        $sesiones->shouldNotReceive('registrarCambios');

        $this->expectException(PresenciaNoDisponible::class);

        (new PresenciaService($fuente, $sesiones))->sincronizar();
    }
}
