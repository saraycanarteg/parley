<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Mensajeria;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnviarMensajeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MensajeController extends Controller
{
    public function __construct(private readonly Mensajeria $mensajeria) {}

    /**
     * POST /api/conversaciones/{id}/mensajes. La respuesta es el ACK: llega después del commit,
     * con el id, el seq y la hora que asignó el servidor. 201 si se guardó ahora, 200 si era un reintento.
     */
    public function enviar(EnviarMensajeRequest $request, int $conversacion): JsonResponse
    {
        $resultado = $this->mensajeria->enviar(
            $request->user(),
            $conversacion,
            $request->validated('clientMessageId'),
            $request->validated('contenido'),
        );

        return response()->json($resultado['mensaje']->paraCliente(), $resultado['nuevo'] ? 201 : 200);
    }

    /** GET /api/conversaciones/{id}/mensajes?antesDeSeq=: páginas de 50, de los últimos hacia atrás. */
    public function historial(Request $request, int $conversacion): JsonResponse
    {
        $antesDeSeq = $request->validate(
            ['antesDeSeq' => ['nullable', 'integer', 'min:1']],
            [
                'antesDeSeq.integer' => 'antesDeSeq debe ser un número entero.',
                'antesDeSeq.min' => 'antesDeSeq debe ser 1 o mayor.',
            ],
        )['antesDeSeq'] ?? null;

        return response()->json(
            $this->mensajeria->historial($request->user(), $conversacion, $antesDeSeq === null ? null : (int) $antesDeSeq),
        );
    }

    /** GET /api/mensajes/buscar?q=: búsqueda por palabra clave en los chats del usuario. */
    public function buscar(Request $request): JsonResponse
    {
        $texto = $request->validate(
            ['q' => ['required', 'string', 'min:2', 'max:100']],
            [
                'q.required' => 'Escribe qué quieres buscar.',
                'q.min' => 'Escribe al menos 2 caracteres.',
                'q.max' => 'Usa como máximo 100 caracteres.',
            ],
        )['q'];

        return response()->json(['resultados' => $this->mensajeria->buscar($request->user(), $texto)]);
    }
}
