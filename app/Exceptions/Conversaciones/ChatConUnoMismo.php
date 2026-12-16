<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

class ChatConUnoMismo extends ApiException
{
    public function __construct()
    {
        parent::__construct('No puedes iniciar un chat contigo.', 'CHAT_CONSIGO_MISMO', 422);
    }
}
