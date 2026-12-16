<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;

class ConversacionActualizada extends EventoTiempoReal
{
    public const CREADA = 'creada';

    public const PARTICIPANTES_AGREGADOS = 'participantes_agregados';

    public const PARTICIPANTE_RETIRADO = 'participante_retirado';

    public const PARTICIPANTE_SALIO = 'participante_salio';

    public function __construct(
        public readonly int $conversacionId,
        public readonly string $motivo,
        public readonly array $destinatarios,
        public readonly array $usuarioIds = [],
    ) {}

    public function tipo(): string
    {
        return 'conversacion.actualizada';
    }

    protected function payload(): array
    {
        return [
            'conversacionId' => $this->conversacionId,
            'motivo' => $this->motivo,
            'usuarioIds' => $this->usuarioIds,
        ];
    }

    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('usuario.'.$id), array_values(array_unique($this->destinatarios)));
    }
}
