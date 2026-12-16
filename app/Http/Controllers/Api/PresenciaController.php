<?php

namespace App\Http\Controllers\Api;

use App\Contracts\ConsultaPresencia;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PresenciaController extends Controller
{
    public function __construct(private readonly ConsultaPresencia $presencia) {}

    /** GET /api/presencia?ids=1,2,3: estado inicial de los avatares que muestra una pantalla. */
    public function index(Request $request): JsonResponse
    {
        $datos = $request->validate(
            ['ids' => ['required', 'string', 'regex:/^\d+(,\d+){0,99}$/']],
            [
                'ids.required' => 'Indica los usuarios a consultar.',
                'ids.regex' => 'Usa ids separados por comas, como máximo 100.',
            ],
        );

        $ids = array_map('intval', explode(',', $datos['ids']));

        return response()->json($this->presencia->estadoDe($ids));
    }
}
