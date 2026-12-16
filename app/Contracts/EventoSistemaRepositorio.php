<?php

namespace App\Contracts;

use App\Models\EventoSistema;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EventoSistemaRepositorio
{
    public function guardar(array $datos): EventoSistema;

    public function consultar(array $filtros, int $porPagina, int $pagina): LengthAwarePaginator;
}
