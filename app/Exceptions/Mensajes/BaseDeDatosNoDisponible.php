<?php

namespace App\Exceptions\Mensajes;

use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

class BaseDeDatosNoDisponible extends ServiceUnavailableHttpException
{
    public function __construct(?Throwable $causa = null)
    {
        parent::__construct(5, 'No se pudo guardar el mensaje. Intenta de nuevo en unos segundos.', $causa);
    }
}
