<?php

namespace App\Exceptions\TiempoReal;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class NoEsParticipante extends AccessDeniedHttpException
{
    public function __construct()
    {
        parent::__construct('No participas en esta conversación.');
    }
}
