<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

class NoEsGrupo extends ApiException
{
    public function __construct()
    {
        parent::__construct('Solo los grupos tienen participantes.', 'NO_ES_GRUPO', 422);
    }
}
