<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;

/**
 * "conversacion.actualizada": se creó un chat o un grupo, o cambiaron sus participantes.
 *
 * Va al canal personal de cada persona afectada (también a quien salió o retiraron, para que
 * el chat desaparezca de su lista). El cliente vuelve a pedir la lista de chats.
 */
class ConversacionActualizada extends EventoTiempoReal
{
    public const CREADA = 'creada';

    public const PARTICIPANTES_AGREGADOS = 'participantes_agregados';

    public const PARTICIPANTE_RETIRADO = 'participante_retirado';

    public const PARTICIPANTE_SALIO = 'participante_salio';

    /**
     * @param  string  $motivo  Una de las constantes de esta clase.
     * @param  list<int>  $destinatarios  ids de quienes reciben el aviso
     * @param  list<int>  $usuarioIds  ids de las personas que entraron o salieron, si aplica
     */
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

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('usuario.'.$id), array_values(array_unique($this->destinatarios)));
    }
}
