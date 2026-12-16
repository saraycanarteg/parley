<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * 401: con correo, no dice si falló el correo o la contraseña, para no revelar qué cuentas existen.
 * Con Google, el mensaje explica por qué no se pudo verificar la cuenta.
 */
class CredencialesInvalidas extends UnauthorizedHttpException
{
    public function __construct(string $mensaje = 'Correo o contraseña incorrectos.')
    {
        parent::__construct('Bearer', $mensaje);
    }
}
