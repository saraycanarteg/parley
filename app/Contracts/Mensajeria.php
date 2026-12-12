<?php

namespace App\Contracts;

use App\Models\Mensaje;
use App\Models\User;

interface Mensajeria
{
    /**
     * Guarda el mensaje en una sola transacción. Si el emisor ya lo había enviado con el mismo
     * clientMessageId (un reintento), devuelve el que ya estaba y "nuevo" queda en false.
     *
     * @return array{mensaje: Mensaje, nuevo: bool}
     */
    public function enviar(User $emisor, int $conversacionId, string $clientMessageId, string $contenido): array;
}
