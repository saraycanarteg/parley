<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/** 401: el token de refresco no existe, ya se usó, se revocó o venció. Hay que volver a iniciar sesión. */
class SesionVencida extends UnauthorizedHttpException
{
    public function __construct()
    {
        parent::__construct('Bearer', 'La sesión venció. Inicia sesión otra vez.');
    }
}
