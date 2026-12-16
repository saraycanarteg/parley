<?php

namespace App\Http\Controllers\Api;

use App\Contracts\ConversacionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\AbrirConversacionRequest;
use App\Http\Requests\AgregarParticipantesRequest;
use App\Http\Requests\CrearGrupoRequest;
use App\Http\Requests\RetirarParticipanteRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ConversacionController extends Controller
{
    public function __construct(private readonly ConversacionService $conversaciones) {}

    public function abrirIndividual(AbrirConversacionRequest $request): JsonResponse
    {
        $resultado = $this->conversaciones->abrirIndividual($request->user(), (int) $request->validated('usuarioId'));

        return response()->json($resultado['conversacion'], $resultado['nueva'] ? 201 : 200);
    }

    public function ver(Request $request, int $conversacion): JsonResponse
    {
        return response()->json($this->conversaciones->ver($request->user(), $conversacion));
    }

    public function crearGrupo(CrearGrupoRequest $request): JsonResponse
    {
        return response()->json(
            $this->conversaciones->crearGrupo($request->user(), $request->validated('nombre'), array_map(intval(...), $request->validated('participantes'))),
            201,
        );
    }

    public function agregarParticipantes(AgregarParticipantesRequest $request, int $grupo): JsonResponse
    {
        return response()->json(
            $this->conversaciones->agregarParticipantes($request->user(), $grupo, array_map(intval(...), $request->validated('usuarioIds'))),
        );
    }

    public function retirarParticipante(RetirarParticipanteRequest $request, int $grupo): JsonResponse
    {
        return response()->json(
            $this->conversaciones->retirarParticipante($request->user(), $grupo, (int) $request->validated('usuarioId')),
        );
    }

    public function salir(Request $request, int $grupo): Response
    {
        $this->conversaciones->salir($request->user(), $grupo);

        return response()->noContent();
    }
}
