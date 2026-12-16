<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class CredencialesInvalidas extends UnauthorizedHttpException
{
    public function __construct(string $mensaje = 'Correo o contraseña incorrectos.')
    {
        parent::__construct('Bearer', $mensaje);
    }
}
