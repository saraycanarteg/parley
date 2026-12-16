<?php

namespace App\Events;

use App\Models\Mensaje;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * "mensaje.nuevo": se guardó un mensaje (después del commit).
 *
 * Va al canal personal de cada participante, también al del emisor: así sus otros dispositivos
 * lo reciben. El dispositivo que lo envió no, porque se difunde con toOthers() y ya tiene el ACK.
 */
class MensajeNuevo extends EventoTiempoReal
{
    /** @param  list<int>  $destinatarios  ids de los participantes activos */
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

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('usuario.'.$id), $this->destinatarios);
    }
}
