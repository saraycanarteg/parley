<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CuentaSuspendida extends AccessDeniedHttpException
{
    public function __construct()
    {
        parent::__construct('La cuenta está suspendida.');
    }
}
