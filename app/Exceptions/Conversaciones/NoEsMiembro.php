<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

/** 404: la persona que se quiere retirar no está (o ya salió) del grupo. */
class NoEsMiembro extends ApiException
{
    public function __construct()
    {
        parent::__construct('Esa persona no está en el grupo.', 'NO_ES_MIEMBRO', 404);
    }
}
