<?php

namespace App\Contracts;

interface CursoresRepositorio
{
    /** Último seq de la conversación, o null si no existe. */
    public function ultimoSeq(int $conversacionId): ?int;

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool;

    /**
     * Ids de quienes siguen en la conversación.
     *
     * @return list<int>
     */
    public function participantesActivos(int $conversacionId): array;

    /**
     * Avanza los cursores del participante en una sola sentencia atómica. Nunca retroceden:
     * si llegan fuera de orden, se queda el mayor. Si avanza el cursor de leído, no_leidos queda en 0.
     *
     * @return array{entregadoHastaSeq: int, leidoHastaSeq: int}|null null si no cambió nada
     */
    public function avanzar(int $conversacionId, int $usuarioId, int $entregadoHastaSeq, int $leidoHastaSeq): ?array;

    /** @return array{entregadoHastaSeq: int, leidoHastaSeq: int} */
    public function cursoresDe(int $conversacionId, int $usuarioId): array;
}
