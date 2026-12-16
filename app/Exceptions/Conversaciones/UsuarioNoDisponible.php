<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;

class UsuarioNoDisponible extends ApiException
{
    public function __construct()
    {
        parent::__construct('Esa persona no existe o su cuenta está suspendida.', 'USUARIO_NO_DISPONIBLE', 404);
    }
}
