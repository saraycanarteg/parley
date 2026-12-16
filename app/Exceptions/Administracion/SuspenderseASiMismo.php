<?php

namespace App\Exceptions\Administracion;

use App\Exceptions\ApiException;

class SuspenderseASiMismo extends ApiException
{
    public function __construct()
    {
        parent::__construct('No puedes suspender tu propia cuenta.', 'SUSPENDERSE_A_SI_MISMO', 422);
    }
}
