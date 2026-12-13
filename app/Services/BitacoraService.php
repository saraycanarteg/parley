<?php

namespace App\Services;

use App\Contracts\ConsultaBitacora;
use App\Contracts\EventoSistemaRepositorio;
use App\Models\EventoSistema;
use Illuminate\Support\Carbon;

class BitacoraService implements ConsultaBitacora
{
    public function __construct(private readonly EventoSistemaRepositorio $eventos) {}

    public function consultar(array $filtros, int $pagina, int $porPagina): array
    {
        if (isset($filtros['desde'])) {
            $filtros['desde'] = Carbon::parse($filtros['desde'])->utc();
        }

        if (isset($filtros['hasta'])) {
            // Una fecha sola (2026-12-10) incluye todo ese día
            $hasta = Carbon::parse($filtros['hasta'])->utc();
            $filtros['hasta'] = $this->esSoloFecha($filtros['hasta']) ? $hasta->endOfDay() : $hasta;
        }

        $paginas = $this->eventos->consultar($filtros, $porPagina, $pagina);

        return [
            'eventos' => collect($paginas->items())->map(fn (EventoSistema $e) => [
                'id' => $e->id,
                'nivel' => $e->nivel->value,
                'tipo' => $e->tipo,
                'descripcion' => $e->descripcion,
                'usuario' => $e->usuario === null ? null : [
                    'id' => $e->usuario->id,
                    'nombre' => $e->usuario->nombre,
                    'nombreUsuario' => $e->usuario->nombre_usuario,
                ],
                'traceId' => $e->trace_id,
                'ip' => $e->ip,
                'datos' => $e->datos ?? (object) [],
                'creadoEn' => $e->created_at?->clone()->utc()->toIso8601ZuluString('millisecond'),
            ])->all(),
            'pagina' => $paginas->currentPage(),
            'porPagina' => $paginas->perPage(),
            'total' => $paginas->total(),
            'ultimaPagina' => $paginas->lastPage(),
        ];
    }

    private function esSoloFecha(string $valor): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1;
    }
}
