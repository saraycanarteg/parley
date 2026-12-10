<?php

namespace App\Contracts;

use App\Models\User;

interface MarcadorEstados
{
    /** @return array{conversacionId: int, entregadoHastaSeq: int, leidoHastaSeq: int} */
    public function marcarEntregado(User $usuario, int $conversacionId, int $hastaSeq): array;

    /** @return array{conversacionId: int, entregadoHastaSeq: int, leidoHastaSeq: int} */
    public function marcarLeido(User $usuario, int $conversacionId, int $hastaSeq): array;
}
