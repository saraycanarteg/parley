<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** 403: las credenciales son correctas, pero un administrador suspendió la cuenta. */
class CuentaSuspendida extends AccessDeniedHttpException
{
    public function __construct()
    {
        parent::__construct('La cuenta está suspendida.');
    }
}
