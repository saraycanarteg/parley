<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;

class EstadoMensaje extends EventoTiempoReal
{
    public function __construct(
        public readonly int $conversacionId,
        public readonly int $usuarioId,
        public readonly int $entregadoHastaSeq,
        public readonly int $leidoHastaSeq,
        public readonly array $destinatarios,
    ) {}

    public function tipo(): string
    {
        return 'mensaje.estado';
    }

    protected function payload(): array
    {
        return [
            'conversacionId' => $this->conversacionId,
            'usuarioId' => $this->usuarioId,
            'entregadoHastaSeq' => $this->entregadoHastaSeq,
            'leidoHastaSeq' => $this->leidoHastaSeq,
        ];
    }

    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('usuario.'.$id), $this->destinatarios);
    }
}
