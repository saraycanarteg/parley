<?php

namespace App\Exceptions\Auth;

use Carbon\CarbonInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/** 429: demasiados intentos fallidos. La cabecera Retry-After dice cuántos segundos faltan. */
class CuentaBloqueada extends TooManyRequestsHttpException
{
    public function __construct(CarbonInterface $hasta)
    {
        $segundos = max(1, (int) ceil(now()->diffInSeconds($hasta, false)));
        $minutos = (int) ceil($segundos / 60);

        parent::__construct(
            $segundos,
            sprintf('Demasiados intentos fallidos. Intenta de nuevo en %d %s.', $minutos, $minutos === 1 ? 'minuto' : 'minutos'),
        );
    }
}
