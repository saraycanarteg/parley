<?php

namespace App\Contracts;

/** Consulta de la bitácora para el administrador (RF-09). */
interface ConsultaBitacora
{
    /**
     * desde y hasta van en ISO 8601 o como fecha sola (AAAA-MM-DD); una fecha sola en hasta incluye
     * todo ese día.
     *
     * @param  array{desde?: string, hasta?: string, nivel?: string, usuarioId?: int, tipo?: string}  $filtros
     * @return array{eventos: list<array<string, mixed>>, pagina: int, porPagina: int, total: int, ultimaPagina: int}
     */
    public function consultar(array $filtros, int $pagina, int $porPagina): array;
}
