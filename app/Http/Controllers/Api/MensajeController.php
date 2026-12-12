<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Mensajeria;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnviarMensajeRequest;
use Illuminate\Http\JsonResponse;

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
}
