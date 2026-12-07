<?php

namespace App\Http\Controllers\Api;

use App\Contracts\VerificadorSalud;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SaludController extends Controller
{
    public function __construct(private VerificadorSalud $salud) {}

    /**
     * GET /api/salud. Responde 503 si la base de datos no está disponible.
     */
    public function __invoke(): JsonResponse
    {
        $resultado = $this->salud->verificar();

        return response()->json(
            [...$resultado, 'timestamp' => now()->toIso8601String()],
            $resultado['estado'] === 'ok' ? 200 : 503,
        );
    }
}
