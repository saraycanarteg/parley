<?php

namespace App\Exceptions\TiempoReal;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ConversacionNoEncontrada extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct('La conversación no existe.');
    }
}
