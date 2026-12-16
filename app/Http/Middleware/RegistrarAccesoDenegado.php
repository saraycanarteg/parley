<?php

namespace App\Http\Middleware;

use App\Contracts\RegistroEventos;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RegistrarAccesoDenegado
{
    public function __construct(private readonly RegistroEventos $bitacora) {}

    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if ($respuesta->getStatusCode() === Response::HTTP_FORBIDDEN) {
            $this->registrar($request, $respuesta);
        }

        return $respuesta;
    }

    private function registrar(Request $request, Response $respuesta): void
    {
        $ruta = '/'.ltrim($request->path(), '/');
        $codigo = $respuesta instanceof JsonResponse ? ($respuesta->getData(true)['codigo'] ?? null) : null;

        $this->bitacora->advertencia('acceso.denegado', "{$request->method()} {$ruta}", $request->user()?->id, array_filter([
            'metodo' => $request->method(),
            'ruta' => $ruta,
            'codigo' => $codigo,
            'canal' => $request->input('channel_name'),
        ], fn ($valor) => $valor !== null));
    }
}
