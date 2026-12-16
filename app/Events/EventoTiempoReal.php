<?php

namespace App\Events;

use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Str;

/**
 * Clase base de todos los eventos que viajan por WebSocket (Reverb).
 *
 * Igual que en subastas, cada evento se difunde en el momento con
 * ShouldBroadcastNow (sin colas). La diferencia es que todos comparten el
 * mismo sobre JSON versionado, para que el cliente los lea de una sola forma:
 *
 *     {v, type, id, timestamp, payload}
 *
 * Cada evento hijo solo define tipo(), payload() y broadcastOn():
 *
 *     class MensajeNuevo extends EventoTiempoReal
 *     {
 *         public function __construct(public Mensaje $mensaje) {}
 *
 *         public function tipo(): string { return 'mensaje.nuevo'; }
 *
 *         protected function payload(): array { return [...]; }
 *
 *         public function broadcastOn(): PrivateChannel { ... }
 *     }
 *
 * En el cliente, Echo escucha el nombre con un punto al inicio
 * (".mensaje.nuevo"), porque broadcastAs() lo cambia por el tipo.
 */
abstract class EventoTiempoReal implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /** Versión del sobre. Sube solo si cambia la forma {v, type, id, timestamp, payload}. */
    public const VERSION = 1;

    private ?string $id = null;

    private ?string $timestamp = null;

    /** Nombre del evento en minúsculas y con punto, por ejemplo "mensaje.nuevo". */
    abstract public function tipo(): string;

    /**
     * Datos propios del evento. Van dentro de "payload".
     *
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;

    /** Identificador único del evento, para que el cliente descarte duplicados. */
    public function id(): string
    {
        return $this->id ??= (string) Str::uuid();
    }

    /** Momento en que se creó el evento, en ISO 8601 y UTC con milisegundos. */
    public function timestamp(): string
    {
        return $this->timestamp ??= CarbonImmutable::now('UTC')->toIso8601ZuluString('millisecond');
    }

    /** Nombre con el que Reverb envía el evento (en vez del nombre de la clase). */
    public function broadcastAs(): string
    {
        return $this->tipo();
    }

    /**
     * Sobre JSON que reciben los clientes.
     *
     * @return array{v: int, type: string, id: string, timestamp: string, payload: array<string, mixed>}
     */
    public function broadcastWith(): array
    {
        return [
            'v' => self::VERSION,
            'type' => $this->tipo(),
            'id' => $this->id(),
            'timestamp' => $this->timestamp(),
            'payload' => $this->payload(),
        ];
    }
}
