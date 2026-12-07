<?php

namespace Tests\Unit;

use App\Services\SaludService;
use Illuminate\Database\ConnectionInterface;
use Mockery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class SaludServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function test_reporta_ok_si_la_base_responde(): void
    {
        $db = Mockery::mock(ConnectionInterface::class);
        $db->shouldReceive('select')->once()->with('select 1')->andReturn([]);

        $resultado = (new SaludService($db))->verificar();

        $this->assertSame(['estado' => 'ok', 'baseDeDatos' => 'ok'], $resultado);
    }

    public function test_reporta_degradado_si_la_base_no_responde(): void
    {
        $db = Mockery::mock(ConnectionInterface::class);
        $db->shouldReceive('select')->andThrow(new RuntimeException('sin conexión'));

        $resultado = (new SaludService($db))->verificar();

        $this->assertSame(['estado' => 'degradado', 'baseDeDatos' => 'caida'], $resultado);
    }
}
