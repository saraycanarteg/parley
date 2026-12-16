<?php

namespace App\Exceptions\Mensajes;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ClientMessageIdEnUso extends ConflictHttpException
{
    public function __construct()
    {
        parent::__construct('Ese clientMessageId ya se usó en otra conversación.');
    }
}
