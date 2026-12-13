<?php

namespace App\Http\Controllers\Api;

use App\Contracts\AdministracionCuentas;
use App\Contracts\ConsultaBitacora;
use App\Enums\NivelEvento;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Rutas de /api/admin: pasan por auth:jwt y rol:ADMINISTRADOR (routes/api/admin.php). */
class AdminController extends Controller
{
    public const POR_PAGINA_EVENTOS = 25;

    public const MAXIMO_POR_PAGINA = 100;

    public function __construct(private readonly AdministracionCuentas $cuentas) {}

    /** GET /api/admin/usuarios?q=&pagina=: usuarios por nombre, de a 20. */
    public function usuarios(Request $request): JsonResponse
    {
        $datos = $request->validate(
            ['q' => ['nullable', 'string', 'max:50'], 'pagina' => ['nullable', 'integer', 'min:1']],
            [
                'q.max' => 'Usa como máximo 50 caracteres.',
                'pagina.integer' => 'pagina debe ser un número entero.',
                'pagina.min' => 'pagina debe ser 1 o mayor.',
            ],
        );

        return response()->json($this->cuentas->listar($datos['q'] ?? null, (int) ($datos['pagina'] ?? 1)));
    }

    /** GET /api/admin/eventos: la bitácora con filtros por fecha, nivel, usuario y tipo, paginada. */
    public function eventos(Request $request, ConsultaBitacora $bitacora): JsonResponse
    {
        $datos = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'nivel' => ['nullable', Rule::enum(NivelEvento::class)],
            'usuarioId' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['nullable', 'string', 'max:60'],
            'pagina' => ['nullable', 'integer', 'min:1'],
            'porPagina' => ['nullable', 'integer', 'min:1', 'max:'.self::MAXIMO_POR_PAGINA],
        ], [
            'desde.date' => 'desde debe ser una fecha (AAAA-MM-DD o ISO 8601).',
            'hasta.date' => 'hasta debe ser una fecha (AAAA-MM-DD o ISO 8601).',
            'hasta.after_or_equal' => 'hasta no puede ser anterior a desde.',
            'nivel.enum' => 'nivel debe ser INFO, ADVERTENCIA o ERROR.',
            'usuarioId.integer' => 'usuarioId debe ser un número entero.',
            'tipo.max' => 'tipo puede tener hasta 60 caracteres.',
            'pagina.integer' => 'pagina debe ser un número entero.',
            'pagina.min' => 'pagina debe ser 1 o mayor.',
            'porPagina.max' => 'porPagina puede ser hasta 100.',
        ]);

        $filtros = array_filter(
            [
                'desde' => $datos['desde'] ?? null,
                'hasta' => $datos['hasta'] ?? null,
                'nivel' => $datos['nivel'] ?? null,
                'usuarioId' => isset($datos['usuarioId']) ? (int) $datos['usuarioId'] : null,
                'tipo' => $datos['tipo'] ?? null,
            ],
            fn ($valor) => $valor !== null && $valor !== '',
        );

        return response()->json($bitacora->consultar(
            $filtros,
            (int) ($datos['pagina'] ?? 1),
            (int) ($datos['porPagina'] ?? self::POR_PAGINA_EVENTOS),
        ));
    }

    /** POST /api/admin/usuarios/{id}/suspender */
    public function suspender(Request $request, int $usuario): JsonResponse
    {
        return response()->json($this->cuentas->suspender($request->user(), $usuario));
    }

    /** POST /api/admin/usuarios/{id}/reactivar */
    public function reactivar(Request $request, int $usuario): JsonResponse
    {
        return response()->json($this->cuentas->reactivar($request->user(), $usuario));
    }
}
