<?php

namespace App\Http\Controllers\Api;

use App\Contracts\MarcadorEstados;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EstadoController extends Controller
{
    public function __construct(private readonly MarcadorEstados $estados) {}

    /** POST /api/conversaciones/{id}/entregado: los mensajes hasta hastaSeq llegaron a este dispositivo. */
    public function entregado(Request $request, int $conversacion): JsonResponse
    {
        return response()->json(
            $this->estados->marcarEntregado($request->user(), $conversacion, $this->hastaSeq($request)),
        );
    }

    /** POST /api/conversaciones/{id}/leido: el usuario vio los mensajes hasta hastaSeq. */
    public function leido(Request $request, int $conversacion): JsonResponse
    {
        return response()->json(
            $this->estados->marcarLeido($request->user(), $conversacion, $this->hastaSeq($request)),
        );
    }

    private function hastaSeq(Request $request): int
    {
        return (int) $request->validate(
            ['hastaSeq' => ['required', 'integer', 'min:1']],
            [
                'hastaSeq.required' => 'Indica hasta qué mensaje (hastaSeq).',
                'hastaSeq.integer' => 'hastaSeq debe ser un número entero.',
                'hastaSeq.min' => 'hastaSeq debe ser 1 o mayor.',
            ],
        )['hastaSeq'];
    }
}
