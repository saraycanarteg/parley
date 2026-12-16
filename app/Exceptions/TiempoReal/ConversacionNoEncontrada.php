<?php

namespace App\Exceptions\TiempoReal;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** 404: la conversación no existe. */
class ConversacionNoEncontrada extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct('La conversación no existe.');
    }
}
