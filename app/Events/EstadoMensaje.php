<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;

/**
 * "mensaje.estado": un participante avanzó sus cursores de entregado o leído.
 *
 * Va al canal personal de cada participante. Con los cursores de todos, el cliente sabe
 * que un mensaje propio está leído cuando todos los demás tienen leidoHastaSeq >= su seq.
 */
class EstadoMensaje extends EventoTiempoReal
{
    /** @param  list<int>  $destinatarios  ids de los participantes activos */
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

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('usuario.'.$id), $this->destinatarios);
    }
}
