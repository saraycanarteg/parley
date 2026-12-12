<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

/** 422: el creador intentó retirarse a sí mismo; para eso está salir. */
class RetirarseASiMismo extends ApiException
{
    public function __construct()
    {
        parent::__construct('Para dejar el grupo usa "Salir del grupo".', 'RETIRARSE_A_SI_MISMO', 422);
    }
}
