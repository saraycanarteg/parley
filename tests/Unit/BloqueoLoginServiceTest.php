<?php

namespace Tests\Unit;

use App\Contracts\IntentosLoginRepositorio;
use App\Services\BloqueoLoginService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class BloqueoLoginServiceTest extends TestCase
{
    private const CORREO = 'dome@parley.test';

    protected function setUp(): void
    {
        Carbon::setTestNow('2026-12-11 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
    }

    private function servicio(array $segundosAtras = [], ?IntentosLoginRepositorio &$repositorio = null): BloqueoLoginService
    {
        $fallos = array_map(fn (int $segundos) => Carbon::now()->subSeconds($segundos), $segundosAtras);
        usort($fallos, fn (CarbonInterface $a, CarbonInterface $b) => $a <=> $b);

        $repositorio = new class($fallos) implements IntentosLoginRepositorio
        {
            public array $anotados = [];

            public ?CarbonInterface $consultadoDesde = null;

            public function __construct(private readonly array $fallos) {}

            public function registrar(string $identificador, ?string $ip, bool $exitoso): void
            {
                $this->anotados[] = [$identificador, $ip, $exitoso];
            }

            public function fallidosDesde(string $identificador, CarbonInterface $desde): array
            {
                $this->consultadoDesde = $desde;

                return array_values(array_filter($this->fallos, fn (CarbonInterface $fallo) => $fallo >= $desde));
            }
        };

        return new BloqueoLoginService($repositorio);
    }

    private function minutos(int $minutos, int $segundos = 0): int
    {
        return $minutos * 60 + $segundos;
    }

    public function test_sin_fallos_se_puede_intentar(): void
    {
        $this->assertNull($this->servicio()->bloqueadoHasta(self::CORREO));
    }

    public function test_cuatro_fallos_todavia_no_bloquean(): void
    {
        $servicio = $this->servicio([$this->minutos(4), $this->minutos(3), $this->minutos(2), $this->minutos(1)]);

        $this->assertNull($servicio->bloqueadoHasta(self::CORREO));
    }

    public function test_el_quinto_fallo_bloquea_quince_minutos_desde_ese_fallo(): void
    {
        $servicio = $this->servicio([$this->minutos(4), $this->minutos(3), $this->minutos(2), $this->minutos(1), 30]);

        $hasta = $servicio->bloqueadoHasta(self::CORREO);

        $this->assertTrue($hasta->equalTo(Carbon::now()->subSeconds(30)->addMinutes(15)));
    }

    public function test_cinco_fallos_repartidos_en_mas_de_diez_minutos_no_bloquean(): void
    {
        $servicio = $this->servicio([$this->minutos(14), $this->minutos(10), $this->minutos(7), $this->minutos(3), $this->minutos(1)]);

        $this->assertNull($servicio->bloqueadoHasta(self::CORREO));
    }

    public function test_diez_minutos_justos_entre_el_primero_y_el_quinto_si_bloquean(): void
    {
        $servicio = $this->servicio([$this->minutos(11), $this->minutos(9), $this->minutos(7), $this->minutos(5), $this->minutos(1)]);

        $this->assertNotNull($servicio->bloqueadoHasta(self::CORREO), 'Diez minutos exactos entran en la ventana.');
    }

    public function test_un_segundo_mas_de_diez_minutos_ya_no_bloquea(): void
    {
        $servicio = $this->servicio([$this->minutos(11, 1), $this->minutos(9), $this->minutos(7), $this->minutos(5), $this->minutos(1)]);

        $this->assertNull($servicio->bloqueadoHasta(self::CORREO));
    }

    public function test_la_ventana_se_desliza_y_toma_los_cinco_que_si_caben(): void
    {
        $servicio = $this->servicio([$this->minutos(24), $this->minutos(20), $this->minutos(8), $this->minutos(6), $this->minutos(4), $this->minutos(2), $this->minutos(1)]);

        $hasta = $servicio->bloqueadoHasta(self::CORREO);

        $this->assertTrue($hasta->equalTo(Carbon::now()->subMinute()->addMinutes(15)));
    }

    public function test_pasados_los_quince_minutos_se_puede_volver_a_intentar(): void
    {
        $servicio = $this->servicio([$this->minutos(19), $this->minutos(18), $this->minutos(17), $this->minutos(16), $this->minutos(15, 1)]);

        $this->assertNull($servicio->bloqueadoHasta(self::CORREO));
    }

    public function test_justo_antes_de_cumplirse_los_quince_minutos_sigue_bloqueado(): void
    {
        $servicio = $this->servicio([$this->minutos(18, 59), $this->minutos(17, 59), $this->minutos(16, 59), $this->minutos(15, 59), $this->minutos(14, 59)]);

        $this->assertNotNull($servicio->bloqueadoHasta(self::CORREO));
    }

    public function test_solo_pide_los_fallos_de_los_ultimos_veinticinco_minutos(): void
    {
        $servicio = $this->servicio([], $repositorio);

        $servicio->bloqueadoHasta(self::CORREO);

        $this->assertTrue($repositorio->consultadoDesde->equalTo(Carbon::now()->subMinutes(25)));
    }

    public function test_registrar_un_fallo_lo_anota_como_no_exitoso(): void
    {
        $servicio = $this->servicio([], $repositorio);

        $servicio->registrarFallo(self::CORREO, '203.0.113.7');

        $this->assertSame([[self::CORREO, '203.0.113.7', false]], $repositorio->anotados);
    }

    public function test_registrar_un_exito_lo_anota_como_exitoso_sin_ip(): void
    {
        $servicio = $this->servicio([], $repositorio);

        $servicio->registrarExito(self::CORREO, null);

        $this->assertSame([[self::CORREO, null, true]], $repositorio->anotados);
    }
}
