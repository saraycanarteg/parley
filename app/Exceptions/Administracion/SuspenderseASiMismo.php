<?php

namespace App\Exceptions\Administracion;

use App\Exceptions\ApiException;

/** 422: un administrador intentó suspenderse a sí mismo. */
class SuspenderseASiMismo extends ApiException
{
    public function __construct()
    {
        parent::__construct('No puedes suspender tu propia cuenta.', 'SUSPENDERSE_A_SI_MISMO', 422);
    }
}
