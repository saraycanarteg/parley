<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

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

    public static function actual(): string
    {
        if (! Context::has('traceId')) {
            Context::add('traceId', (string) Str::uuid());
        }

        return (string) Context::get('traceId');
    }
}
