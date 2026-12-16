<?php

namespace App\Contracts;

interface CursoresRepositorio
{
    public function ultimoSeq(int $conversacionId): ?int;

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool;

    public function participantesActivos(int $conversacionId): array;

    public function avanzar(int $conversacionId, int $usuarioId, int $entregadoHastaSeq, int $leidoHastaSeq): ?array;

    public function cursoresDe(int $conversacionId, int $usuarioId): array;
}
