<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;

/**
 * "cuenta.suspendida": un administrador suspendió la cuenta (RF-03).
 *
 * Va al canal personal del usuario, a todos sus dispositivos, justo antes de que el servidor cierre
 * sus WebSockets. El cliente muestra el aviso y cierra la sesión.
 */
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
