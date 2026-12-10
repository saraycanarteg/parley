<?php

namespace Tests\Unit;

use App\Contracts\FuentePresencia;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use App\Services\PresenciaReverb;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Broadcasting\BroadcastManager;
use Mockery;
use PHPUnit\Framework\TestCase;
use Pusher\Pusher;
use RuntimeException;

class PresenciaReverbTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    private function fuenteCon(Pusher $pusher): PresenciaReverb
    {
        $broadcaster = Mockery::mock(PusherBroadcaster::class);
        $broadcaster->shouldReceive('getPusher')->andReturn($pusher);

        $manager = Mockery::mock(BroadcastManager::class);
        $manager->shouldReceive('connection')->with('reverb')->andReturn($broadcaster);

        return new PresenciaReverb($manager);
    }

    public function test_devuelve_los_ids_del_canal_de_presencia(): void
    {
        $pusher = Mockery::mock(Pusher::class);
        $pusher->shouldReceive('getPresenceUsers')->once()->with(FuentePresencia::CANAL)->andReturn(
            (object) ['users' => [(object) ['id' => '4'], (object) ['id' => '7'], (object) ['id' => '4']]],
        );

        $this->assertSame([4, 7], $this->fuenteCon($pusher)->usuariosConectados());
    }

    public function test_un_canal_vacio_devuelve_una_lista_vacia(): void
    {
        $pusher = Mockery::mock(Pusher::class);
        $pusher->shouldReceive('getPresenceUsers')->andReturn((object) ['users' => []]);

        $this->assertSame([], $this->fuenteCon($pusher)->usuariosConectados());
    }

    public function test_si_reverb_no_responde_lanza_presencia_no_disponible(): void
    {
        $pusher = Mockery::mock(Pusher::class);
        $pusher->shouldReceive('getPresenceUsers')->andThrow(new RuntimeException('Connection refused'));

        $this->expectException(PresenciaNoDisponible::class);

        $this->fuenteCon($pusher)->usuariosConectados();
    }
}
