<?php

use App\Exceptions\ApiException;
use App\Exceptions\ManejadorErrores;
use App\Http\Middleware\AsignarTraceId;
use App\Http\Middleware\ExigirRol;
use App\Http\Middleware\RegistrarAccesoDenegado;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Jeancarlo: autorización de canales con el guard jwt (POST /api/broadcasting/auth)
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:jwt']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Dome: sin sesión, la API responde 401 (no redirige); las páginas van a /login
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');

        // Jeancarlo: detrás de Caddy, la petición llega a app por HTTP; X-Forwarded-Proto
        // dice que fue HTTPS, así las URLs y las cookies salen con https
        $middleware->trustProxies(at: '*');

        // Danny: cada petición lleva un traceId (cabecera X-Trace-Id, logs y bitácora)
        $middleware->prepend(AsignarTraceId::class);

        // Danny: rol:ADMINISTRADOR y cada 403 de la API queda en la bitácora como acceso.denegado
        $middleware->alias(['rol' => ExigirRol::class]);
        $middleware->appendToGroup('api', RegistrarAccesoDenegado::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Danny: respuesta estándar {codigo, mensaje, timestamp, traceId} en toda la API, sin
        // stack trace aunque APP_DEBUG sea true (ver App\Exceptions\ManejadorErrores)
        $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*') || $request->expectsJson()
            ? app(ManejadorErrores::class)->responder($e)
            : null);
        // Un error de negocio (4xx) no es una falla: no llena laravel.log con su traza
        $exceptions->dontReport([ApiException::class]);
    })->create();
