<?php

namespace App\Contracts;

use App\Models\User;

interface MarcadorEstados
{
    public function marcarEntregado(User $usuario, int $conversacionId, int $hastaSeq): array;

    public function marcarLeido(User $usuario, int $conversacionId, int $hastaSeq): array;
}
