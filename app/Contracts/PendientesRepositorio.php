<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface PendientesRepositorio
{
    public function despuesDe(int $usuarioId, array $ultimoSeqPorConversacion, int $limite): Collection;
}
