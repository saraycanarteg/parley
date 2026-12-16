<?php

namespace App\Events;

use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Str;

abstract class EventoTiempoReal implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public const VERSION = 1;

    private ?string $id = null;

    private ?string $timestamp = null;

    abstract public function tipo(): string;

    abstract protected function payload(): array;

    public function id(): string
    {
        return $this->id ??= (string) Str::uuid();
    }

    public function timestamp(): string
    {
        return $this->timestamp ??= CarbonImmutable::now('UTC')->toIso8601ZuluString('millisecond');
    }

    public function broadcastAs(): string
    {
        return $this->tipo();
    }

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
