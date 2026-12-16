<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface BuscadorRepositorio
{
    public function buscar(int $usuarioId, string $texto, int $limite): Collection;
}
