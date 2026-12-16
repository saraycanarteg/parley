<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;

class CuentaSuspendida extends EventoTiempoReal
{
    public function __construct(public readonly int $usuarioId) {}

    public function tipo(): string
    {
        return 'cuenta.suspendida';
    }

    protected function payload(): array
    {
        return [
            'usuarioId' => $this->usuarioId,
            'mensaje' => 'Un administrador suspendió tu cuenta.',
        ];
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('usuario.'.$this->usuarioId);
    }
}
