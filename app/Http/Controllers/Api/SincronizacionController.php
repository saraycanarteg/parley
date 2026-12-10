<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Sincronizador;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SincronizacionController extends Controller
{
    private const MAXIMO_CONVERSACIONES = 100;

    public function __construct(private readonly Sincronizador $sincronizador) {}

    /** GET /api/sync?desde[5]=40&desde[9]=3 → mensajes con seq > 40 en la 5 y seq > 3 en la 9. */
    public function index(Request $request): JsonResponse
    {
        $desde = $request->validate(
            [
                'desde' => ['required', 'array', 'max:'.self::MAXIMO_CONVERSACIONES],
                'desde.*' => ['required', 'integer', 'min:0'],
            ],
            [
                'desde.required' => 'Indica el último seq de cada conversación en desde[id]=seq.',
                'desde.array' => 'Usa desde[id]=seq por cada conversación.',
                'desde.max' => 'Como máximo '.self::MAXIMO_CONVERSACIONES.' conversaciones por consulta.',
                'desde.*.integer' => 'Cada seq debe ser un número entero.',
                'desde.*.min' => 'Cada seq debe ser 0 o mayor.',
            ],
        )['desde'];

        $ultimoSeq = [];
        foreach ($desde as $conversacionId => $seq) {
            if (! ctype_digit((string) $conversacionId)) {
                throw ValidationException::withMessages(['desde' => 'Cada clave de desde debe ser el id de una conversación.']);
            }

            $ultimoSeq[(int) $conversacionId] = (int) $seq;
        }

        return response()->json($this->sincronizador->pendientes($request->user(), $ultimoSeq));
    }
}
