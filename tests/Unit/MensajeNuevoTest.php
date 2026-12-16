<?php

namespace Tests\Unit;

use App\Events\MensajeNuevo;
use App\Models\Mensaje;
use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use PHPUnit\Framework\TestCase;

class MensajeNuevoTest extends TestCase
{
    private function mensaje(): Mensaje
    {
        $mensaje = new Mensaje([
            'conversacion_id' => 7,
            'emisor_id' => 3,
            'seq' => 42,
            'client_message_id' => '6f1c1c55-8f3a-4a4c-9a55-2b0c6a3d9e10',
            'contenido' => 'Hola',
        ]);
        $mensaje->id = 99;
        $mensaje->created_at = CarbonImmutable::parse('2026-12-08T15:04:05.123Z');

        return $mensaje;
    }

    public function test_es_mensaje_nuevo_y_se_difunde_en_el_momento(): void
    {
        $evento = new MensajeNuevo($this->mensaje(), [3, 5]);

        $this->assertInstanceOf(ShouldBroadcastNow::class, $evento);
        $this->assertSame('mensaje.nuevo', $evento->broadcastAs());
    }

    public function test_el_payload_es_el_mensaje_como_lo_ve_el_cliente(): void
    {
        $sobre = (new MensajeNuevo($this->mensaje(), [3, 5]))->broadcastWith();

        $this->assertSame(1, $sobre['v']);
        $this->assertSame([
            'id' => 99,
            'conversacionId' => 7,
            'seq' => 42,
            'emisorId' => 3,
            'clientMessageId' => '6f1c1c55-8f3a-4a4c-9a55-2b0c6a3d9e10',
            'contenido' => 'Hola',
            'creadoEn' => '2026-12-08T15:04:05.123Z',
        ], $sobre['payload']);
    }

    public function test_va_al_canal_personal_de_cada_participante(): void
    {
        $canales = (new MensajeNuevo($this->mensaje(), [3, 5]))->broadcastOn();

        $this->assertSame(
            ['private-usuario.3', 'private-usuario.5'],
            array_map(fn (PrivateChannel $canal) => $canal->name, $canales),
        );
    }
}
