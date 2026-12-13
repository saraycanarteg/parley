<?php

namespace App\Exceptions;

use App\Http\Middleware\AsignarTraceId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Manejador central de excepciones de la API (RNF-08, tema 2.1.4 del sílabo).
 *
 * Toda excepción que llega a una ruta /api sale con la misma forma:
 *
 *     {"codigo": "NO_ES_PARTICIPANTE", "mensaje": "No participas en esta conversación.",
 *      "timestamp": "2026-12-07T20:15:03.120Z", "traceId": "<uuid>"}
 *
 * Los errores de validación (422) agregan "errores" con el detalle por campo.
 *
 * Nunca sale el stack trace ni el texto de una excepción interna, aunque APP_DEBUG sea true:
 * un error inesperado responde 500 con un mensaje genérico, y el detalle queda en el log
 * "parley" con el mismo traceId para buscarlo.
 */
class ManejadorErrores
{
    /** Código y mensaje por estado HTTP, para las excepciones que no traen los suyos. */
    private const POR_ESTADO = [
        400 => ['SOLICITUD_INVALIDA', 'La solicitud no es válida.'],
        401 => ['NO_AUTENTICADO', 'Inicia sesión para continuar.'],
        403 => ['PROHIBIDO', 'No tienes permiso para hacer esto.'],
        404 => ['NO_ENCONTRADO', 'Lo que buscas no existe.'],
        405 => ['METODO_NO_PERMITIDO', 'Esa acción no está permitida en esta ruta.'],
        409 => ['CONFLICTO', 'La solicitud choca con el estado actual.'],
        413 => ['DEMASIADO_GRANDE', 'Lo que enviaste es demasiado grande.'],
        419 => ['SESION_EXPIRADA', 'La página expiró. Recárgala e intenta de nuevo.'],
        422 => ['VALIDACION', 'Revisa los datos enviados.'],
        429 => ['DEMASIADAS_SOLICITUDES', 'Vas muy rápido. Espera un momento e intenta de nuevo.'],
        503 => ['SERVICIO_NO_DISPONIBLE', 'El servicio no está disponible. Intenta de nuevo en unos segundos.'],
    ];

    private const ERROR_INTERNO = ['ERROR_INTERNO', 'Ocurrió un error inesperado. Intenta de nuevo.'];

    /** Respuesta estándar para la excepción, o null si ya trae su propia respuesta. */
    public function responder(Throwable $e): ?JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            return null; // la respuesta ya la armó quien la lanzó
        }

        [$estado, $codigo, $mensaje, $cabeceras] = $this->clasificar($e);

        $cuerpo = [
            'codigo' => $codigo,
            'mensaje' => $mensaje,
            'timestamp' => Carbon::now('UTC')->toIso8601ZuluString('millisecond'),
            'traceId' => AsignarTraceId::actual(),
        ];

        if ($e instanceof ValidationException) {
            $cuerpo['errores'] = $e->errors();
        }

        if ($estado >= 500) {
            $this->registrar($e, $codigo);
        }

        return new JsonResponse($cuerpo, $estado, $cabeceras);
    }

    /**
     * Deja el error del servidor (5xx) en el log "parley", con el traceId en el contexto. Se hace al
     * armar la respuesta y no en report(): Laravel no reporta las HttpException, y así también
     * queda, por ejemplo, el 503 de la base de datos caída.
     */
    private function registrar(Throwable $e, string $codigo): void
    {
        Log::channel('parley')->error($codigo.': '.$e->getMessage(), [
            'excepcion' => $e::class,
            'archivo' => $e->getFile().':'.$e->getLine(),
        ]);
    }

    /** @return array{0: int, 1: string, 2: string, 3: array<string, string>} */
    private function clasificar(Throwable $e): array
    {
        if ($e instanceof ApiException) {
            return [$e->estado(), $e->codigo(), $e->getMessage(), $e->cabeceras()];
        }

        if ($e instanceof ValidationException) {
            return [$e->status, 'VALIDACION', $this->primerError($e), []];
        }

        if ($e instanceof AuthenticationException) {
            return [401, ...self::POR_ESTADO[401], []];
        }

        if ($e instanceof HttpExceptionInterface) {
            $estado = $e->getStatusCode();
            [$codigo, $mensaje] = self::POR_ESTADO[$estado] ?? ($estado >= 500 ? self::ERROR_INTERNO : self::POR_ESTADO[400]);

            // Las excepciones del equipo (App\Exceptions\...) traen un código y un mensaje pensados
            // para el usuario. Las de Laravel o Symfony vienen en inglés o con datos internos.
            if ($this->esPropia($e)) {
                $codigo = Str::upper(Str::snake(class_basename($e)));
                $mensaje = $e->getMessage() !== '' ? $e->getMessage() : $mensaje;
            }

            return [$estado, $codigo, $mensaje, $e->getHeaders()];
        }

        return [500, ...self::ERROR_INTERNO, []];
    }

    private function esPropia(Throwable $e): bool
    {
        return str_starts_with($e::class, 'App\\');
    }

    private function primerError(ValidationException $e): string
    {
        $primero = collect($e->errors())->flatten()->first();

        return is_string($primero) ? $primero : self::POR_ESTADO[422][1];
    }
}
