<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le da a cada petición un traceId (UUID) para seguirla de punta a punta (observabilidad).
 *
 * - Si el cliente ya manda X-Trace-Id con un UUID válido, se usa ese; si no, se genera uno.
 * - Queda en el Context de Laravel: cada línea de log de la petición lo lleva solo, y la
 *   bitácora (RegistroEventos) y el manejador de errores lo leen de ahí.
 * - Sale en la cabecera X-Trace-Id de toda respuesta, también en las de error.
 */
class AsignarTraceId
{
    public const CABECERA = 'X-Trace-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $recibido = (string) $request->header(self::CABECERA, '');
        $traceId = Str::isUuid($recibido) ? strtolower($recibido) : (string) Str::uuid();

        Context::add('traceId', $traceId);

        $respuesta = $next($request);
        $respuesta->headers->set(self::CABECERA, $traceId);

        return $respuesta;
    }

    /** El traceId de la petición actual; fuera de una petición (consola) crea uno. */
    public static function actual(): string
    {
        if (! Context::has('traceId')) {
            Context::add('traceId', (string) Str::uuid());
        }

        return (string) Context::get('traceId');
    }
}
