<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface BandejaRepositorio
{
    public function conversacionesDe(int $usuarioId): Collection;
}
