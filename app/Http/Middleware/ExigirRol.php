<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigirRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $rol = $request->user()?->rol?->value;

        if ($rol === null || ! in_array($rol, $roles, true)) {
            throw new ApiException('Esta sección es solo para administradores.', 'ROL_INSUFICIENTE', 403);
        }

        return $next($request);
    }
}
