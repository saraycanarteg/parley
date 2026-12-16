<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class ApiException extends RuntimeException
{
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

    public function cabeceras(): array
    {
        return $this->cabeceras;
    }
}
