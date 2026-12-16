<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Error de negocio que la API devuelve con la respuesta estándar (RNF-08):
 *
 *     {codigo, mensaje, timestamp, traceId}
 *
 * Los servicios lanzan una hija con su código propio y el estado HTTP que corresponde, y el
 * manejador central (ManejadorErrores) arma la respuesta. El mensaje es para el usuario: se
 * muestra tal cual, así que nunca lleva datos internos.
 */
class ApiException extends RuntimeException
{
    /**
     * @param  string  $codigo  Código estable en MAYÚSCULAS, por ejemplo "NO_ES_GRUPO".
     * @param  int  $estado  Código HTTP (4xx o 5xx).
     * @param  array<string, string>  $cabeceras  Cabeceras extra de la respuesta (por ejemplo Retry-After).
     */
    public function __construct(
        string $mensaje,
        private readonly string $codigo,
        private readonly int $estado = 400,
        private readonly array $cabeceras = [],
        ?Throwable $causa = null,
    ) {
        parent::__construct($mensaje, 0, $causa);
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function estado(): int
    {
        return $this->estado;
    }

    /** @return array<string, string> */
    public function cabeceras(): array
    {
        return $this->cabeceras;
    }
}
