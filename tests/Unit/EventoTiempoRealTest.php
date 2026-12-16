<?php

namespace Tests\Unit;

use App\Events\EventoTiempoReal;
use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Support\Str;
use PHPUnit\Framework\TestCase;

class EventoTiempoRealTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
    }

    private function eventoDePrueba(): EventoTiempoReal
    {
        return new class(7, 'hola') extends EventoTiempoReal
        {
            public function __construct(public int $conversacionId, public string $texto) {}

            public function tipo(): string
            {
                return 'prueba.enviada';
            }

            protected function payload(): array
            {
                return ['conversacionId' => $this->conversacionId, 'texto' => $this->texto];
            }

            public function broadcastOn(): PrivateChannel
            {
                return new PrivateChannel('conversacion.'.$this->conversacionId);
            }
        };
    }

    public function test_se_difunde_al_instante_sin_colas(): void
    {
        $this->assertInstanceOf(ShouldBroadcastNow::class, $this->eventoDePrueba());
    }

    public function test_genera_el_sobre_versionado(): void
    {
        CarbonImmutable::setTestNow('2026-12-07 15:30:45.123');

        $sobre = $this->eventoDePrueba()->broadcastWith();

        $this->assertSame(['v', 'type', 'id', 'timestamp', 'payload'], array_keys($sobre));
        $this->assertSame(EventoTiempoReal::VERSION, $sobre['v']);
        $this->assertSame('prueba.enviada', $sobre['type']);
        $this->assertTrue(Str::isUuid($sobre['id']));
        $this->assertSame('2026-12-07T15:30:45.123Z', $sobre['timestamp']);
        $this->assertSame(['conversacionId' => 7, 'texto' => 'hola'], $sobre['payload']);
    }

    public function test_el_nombre_difundido_es_el_tipo(): void
    {
        $this->assertSame('prueba.enviada', $this->eventoDePrueba()->broadcastAs());
    }

    public function test_el_id_y_el_timestamp_no_cambian_en_el_mismo_evento(): void
    {
        $evento = $this->eventoDePrueba();

        $primero = $evento->broadcastWith();
        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinute());
        $segundo = $evento->broadcastWith();

        $this->assertSame($primero['id'], $segundo['id']);
        $this->assertSame($primero['timestamp'], $segundo['timestamp']);
    }

    public function test_cada_evento_tiene_un_id_distinto(): void
    {
        $this->assertNotSame($this->eventoDePrueba()->id(), $this->eventoDePrueba()->id());
    }

    public function test_el_sobre_se_serializa_a_json(): void
    {
        $json = json_encode($this->eventoDePrueba()->broadcastWith(), JSON_THROW_ON_ERROR);

        $this->assertJson($json);
        $this->assertStringContainsString('"type":"prueba.enviada"', $json);
    }
}
