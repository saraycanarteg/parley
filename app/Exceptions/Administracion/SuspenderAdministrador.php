<?php

namespace App\Exceptions\Administracion;

use App\Exceptions\ApiException;

/** 422: se intentó suspender a una cuenta con rol ADMINISTRADOR. */
class SuspenderAdministrador extends ApiException
{
    public function __construct()
    {
        parent::__construct('No se puede suspender a otro administrador.', 'SUSPENDER_ADMINISTRADOR', 422);
    }
}
