<?php

namespace App\Contracts;

use App\Models\Mensaje;
use Illuminate\Support\Collection;

interface MensajeRepositorio
{
    public function bloquearConversacion(int $conversacionId): ?int;

    public function existeConversacion(int $conversacionId): bool;

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool;

    public function participantesActivos(int $conversacionId): array;

    public function participantesConCursores(int $conversacionId): Collection;

    public function anteriores(int $conversacionId, ?int $antesDeSeq, int $limite): Collection;

    public function porClientMessageId(int $emisorId, string $clientMessageId): ?Mensaje;

    public function crear(int $conversacionId, int $emisorId, int $seq, string $clientMessageId, string $contenido): Mensaje;

    public function registrarComoUltimo(Mensaje $mensaje): void;
}
