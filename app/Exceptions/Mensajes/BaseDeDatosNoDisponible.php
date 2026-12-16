<?php

namespace App\Exceptions\Mensajes;

use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/**
 * 503: la base de datos no respondió y el mensaje no se guardó.
 *
 * Teorema CAP: ante una partición se prioriza la consistencia. Es mejor rechazar el envío
 * que confirmar un mensaje que no quedó guardado (RNF-06).
 */
class BaseDeDatosNoDisponible extends ServiceUnavailableHttpException
{
    public function __construct(?Throwable $causa = null)
    {
        parent::__construct(5, 'No se pudo guardar el mensaje. Intenta de nuevo en unos segundos.', $causa);
    }
}
