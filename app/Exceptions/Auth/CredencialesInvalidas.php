<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/** 401: no dice si falló el correo o la contraseña, para no revelar qué cuentas existen. */
class CredencialesInvalidas extends UnauthorizedHttpException
{
    public function __construct()
    {
        parent::__construct('Bearer', 'Correo o contraseña incorrectos.');
    }
}
