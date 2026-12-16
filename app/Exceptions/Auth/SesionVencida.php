<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class SesionVencida extends UnauthorizedHttpException
{
    public function __construct()
    {
        parent::__construct('Bearer', 'La sesión venció. Inicia sesión otra vez.');
    }
}
