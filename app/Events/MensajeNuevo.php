<?php

namespace App\Events;

use App\Models\Mensaje;
use Illuminate\Broadcasting\PrivateChannel;

class MensajeNuevo extends EventoTiempoReal
{
    public function __construct(
        public readonly Mensaje $mensaje,
        public readonly array $destinatarios,
    ) {}

    public function tipo(): string
    {
        return 'mensaje.nuevo';
    }

    protected function payload(): array
    {
        return $this->mensaje->paraCliente();
    }

    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('usuario.'.$id), $this->destinatarios);
    }
}
