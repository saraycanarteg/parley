<?php

namespace App\Repositories;

use App\Contracts\EventoSistemaRepositorio;
use App\Models\EventoSistema;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EventoSistemaRepositorioEloquent implements EventoSistemaRepositorio
{
    public function guardar(array $datos): EventoSistema
    {
        return EventoSistema::create($datos);
    }

    public function consultar(array $filtros, int $porPagina, int $pagina): LengthAwarePaginator
    {
        // Cada filtro usa uno de los índices de eventos_sistema (created_at, nivel, tipo y user_id)
        return EventoSistema::query()
            ->with('usuario:id,nombre,nombre_usuario')
            ->when(isset($filtros['desde']), fn ($q) => $q->where('created_at', '>=', $filtros['desde']))
            ->when(isset($filtros['hasta']), fn ($q) => $q->where('created_at', '<=', $filtros['hasta']))
            ->when(isset($filtros['nivel']), fn ($q) => $q->where('nivel', $filtros['nivel']))
            ->when(isset($filtros['usuarioId']), fn ($q) => $q->where('user_id', $filtros['usuarioId']))
            ->when(isset($filtros['tipo']), fn ($q) => $q->where('tipo', 'like', addcslashes($filtros['tipo'], '%_\\').'%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($porPagina, ['*'], 'pagina', $pagina);
    }
}
