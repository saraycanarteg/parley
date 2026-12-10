<?php

namespace App\Exceptions\TiempoReal;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** 403: el usuario no está (o ya salió) de la conversación. */
class NoEsParticipante extends AccessDeniedHttpException
{
    public function __construct()
    {
        parent::__construct('No participas en esta conversación.');
    }
}
