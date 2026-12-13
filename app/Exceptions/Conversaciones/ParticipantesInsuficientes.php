<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

/** 422: un grupo necesita al menos 3 personas contando a quien lo crea. */
class ParticipantesInsuficientes extends ApiException
{
    public function __construct()
    {
        parent::__construct('Un grupo necesita al menos 3 personas contándote a ti.', 'PARTICIPANTES_INSUFICIENTES', 422);
    }
}
