<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

/** 422: se pidió un chat individual con uno mismo. */
class ChatConUnoMismo extends ApiException
{
    public function __construct()
    {
        parent::__construct('No puedes iniciar un chat contigo.', 'CHAT_CONSIGO_MISMO', 422);
    }
}
