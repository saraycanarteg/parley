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

    /**
     * Una página del historial: hasta 50 mensajes anteriores a $antesDeSeq (o los últimos), en
     * orden, si quedan más atrás, y los participantes con sus cursores (para los ticks).
     *
     * @return array{mensajes: list<array<string, mixed>>, hayMas: bool, participantes: list<array<string, mixed>>}
     */
    public function historial(User $usuario, int $conversacionId, ?int $antesDeSeq): array;

    /**
     * Hasta 30 mensajes de los chats del usuario con esas palabras, del más reciente al más antiguo.
     *
     * @return list<array<string, mixed>>
     */
    public function buscar(User $usuario, string $texto): array;
}
