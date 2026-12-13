<?php

namespace App\Http\Controllers\Api;

use App\Contracts\AdministracionCuentas;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Rutas de /api/admin: pasan por auth:jwt y rol:ADMINISTRADOR (routes/api/admin.php). */
class AdminController extends Controller
{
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
