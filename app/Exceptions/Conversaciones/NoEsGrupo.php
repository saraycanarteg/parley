<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

/** 422: la conversación es un chat individual. */
class NoEsGrupo extends ApiException
{
    public function __construct()
    {
        parent::__construct('Solo los grupos tienen participantes.', 'NO_ES_GRUPO', 422);
    }
}
