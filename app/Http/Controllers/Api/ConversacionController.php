<?php

namespace App\Http\Controllers\Api;

use App\Contracts\ConversacionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\AbrirConversacionRequest;
use Illuminate\Http\JsonResponse;

class ConversacionController extends Controller
{
    public function __construct(private readonly ConversacionService $conversaciones) {}

    /** POST /api/conversaciones: el chat 1 a 1 con usuarioId. 201 si se creó, 200 si ya existía. */
    public function abrirIndividual(AbrirConversacionRequest $request): JsonResponse
    {
        $resultado = $this->conversaciones->abrirIndividual($request->user(), (int) $request->validated('usuarioId'));

        return response()->json($resultado['conversacion'], $resultado['nueva'] ? 201 : 200);
    }
}
