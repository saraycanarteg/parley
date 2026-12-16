<?php

namespace App\Contracts;

interface ConsultaBitacora
{
    public function consultar(array $filtros, int $pagina, int $porPagina): array;
}
