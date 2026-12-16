<?php

namespace App\Contracts;

use App\Models\EventoSistema;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Acceso a la tabla eventos_sistema (bitácora). */
interface EventoSistemaRepositorio
{
    /** @param  array{nivel: string, tipo: string, descripcion: string, user_id: ?int, trace_id: ?string, ip: ?string, datos: array<string, mixed>}  $datos */
    public function guardar(array $datos): EventoSistema;

    /**
     * Eventos del más reciente al más antiguo, con su usuario. El filtro tipo es por prefijo:
     * "login" trae login.exitoso, login.fallido, etc.
     *
     * @param  array{desde?: CarbonInterface, hasta?: CarbonInterface, nivel?: string, usuarioId?: int, tipo?: string}  $filtros
     * @return LengthAwarePaginator<int, EventoSistema>
     */
    public function consultar(array $filtros, int $porPagina, int $pagina): LengthAwarePaginator;
}
