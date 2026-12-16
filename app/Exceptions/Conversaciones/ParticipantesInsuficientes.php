<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

class ParticipantesInsuficientes extends ApiException
{
    public function __construct()
    {
        parent::__construct('Un grupo necesita al menos 3 personas contándote a ti.', 'PARTICIPANTES_INSUFICIENTES', 422);
    }
}
