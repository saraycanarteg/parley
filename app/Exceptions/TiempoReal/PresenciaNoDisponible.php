<?php

namespace App\Exceptions\TiempoReal;

use RuntimeException;
use Throwable;

class PresenciaNoDisponible extends RuntimeException
{
    public function __construct(?Throwable $causa = null)
    {
        parent::__construct('El servidor WebSocket no respondió a la consulta de presencia.', 0, $causa);
    }
}
