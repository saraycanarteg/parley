<?php

namespace App\Exceptions\Administracion;

use App\Exceptions\ApiException;

class SuspenderAdministrador extends ApiException
{
    public function __construct()
    {
        parent::__construct('No se puede suspender a otro administrador.', 'SUSPENDER_ADMINISTRADOR', 422);
    }
}
