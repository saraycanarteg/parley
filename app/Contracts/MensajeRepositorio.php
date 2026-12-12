<?php

namespace App\Contracts;

use App\Models\Mensaje;

interface MensajeRepositorio
{
    /**
     * Bloquea la fila de la conversación hasta el fin de la transacción (SELECT ... FOR UPDATE)
     * y devuelve su último seq, o null si no existe. Dos envíos a la vez esperan su turno.
     */
    public function bloquearConversacion(int $conversacionId): ?int;

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool;

    /**
     * Ids de quienes siguen en la conversación.
     *
     * @return list<int>
     */
    public function participantesActivos(int $conversacionId): array;

    /** El mensaje que este emisor ya envió con ese clientMessageId, si existe. */
    public function porClientMessageId(int $emisorId, string $clientMessageId): ?Mensaje;

    public function crear(int $conversacionId, int $emisorId, int $seq, string $clientMessageId, string $contenido): Mensaje;

    /**
     * Deja el mensaje como el último de la conversación, suma un no leído a los demás
     * participantes y avanza los cursores del emisor hasta su propio mensaje.
     */
    public function registrarComoUltimo(Mensaje $mensaje): void;
}
