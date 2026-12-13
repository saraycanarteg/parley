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

    /** POST /api/conversaciones: el chat 1 a 1 con usuarioId. 201 si se creó, 200 si ya existía. */
    public function abrirIndividual(AbrirConversacionRequest $request): JsonResponse
    {
        $resultado = $this->conversaciones->abrirIndividual($request->user(), (int) $request->validated('usuarioId'));

        return response()->json($resultado['conversacion'], $resultado['nueva'] ? 201 : 200);
    }

    /** GET /api/conversaciones/{id}: datos y participantes. 403 si no participa, 404 si no existe. */
    public function ver(Request $request, int $conversacion): JsonResponse
    {
        return response()->json($this->conversaciones->ver($request->user(), $conversacion));
    }

    /** POST /api/grupos: crea el grupo con {nombre, participantes}. Quien lo crea entra como creador. */
    public function crearGrupo(CrearGrupoRequest $request): JsonResponse
    {
        return response()->json(
            $this->conversaciones->crearGrupo($request->user(), $request->validated('nombre'), array_map(intval(...), $request->validated('participantes'))),
            201,
        );
    }

    /** POST /api/grupos/{id}/participantes: solo el creador agrega personas ({usuarioIds}). */
    public function agregarParticipantes(AgregarParticipantesRequest $request, int $grupo): JsonResponse
    {
        return response()->json(
            $this->conversaciones->agregarParticipantes($request->user(), $grupo, array_map(intval(...), $request->validated('usuarioIds'))),
        );
    }

    /** DELETE /api/grupos/{id}/participantes: solo el creador retira a una persona ({usuarioId}). */
    public function retirarParticipante(RetirarParticipanteRequest $request, int $grupo): JsonResponse
    {
        return response()->json(
            $this->conversaciones->retirarParticipante($request->user(), $grupo, (int) $request->validated('usuarioId')),
        );
    }

    /** POST /api/grupos/{id}/salir: el usuario deja el grupo. 204 sin cuerpo. */
    public function salir(Request $request, int $grupo): Response
    {
        $this->conversaciones->salir($request->user(), $grupo);

        return response()->noContent();
    }
}
