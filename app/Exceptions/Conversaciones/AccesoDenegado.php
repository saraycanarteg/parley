<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

/** 403: la política de la conversación no permite la acción. El mensaje dice por qué. */
class AccesoDenegado extends ApiException
{
    public function __construct(string $mensaje = 'No tienes permiso para hacer esto.')
    {
        parent::__construct($mensaje, 'ACCESO_DENEGADO', 403);
    }
}
