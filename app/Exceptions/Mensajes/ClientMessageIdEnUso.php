<?php

namespace App\Exceptions\Mensajes;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** 409: el emisor ya usó ese clientMessageId para un mensaje de otra conversación. */
class ClientMessageIdEnUso extends ConflictHttpException
{
    public function __construct()
    {
        parent::__construct('Ese clientMessageId ya se usó en otra conversación.');
    }
}
