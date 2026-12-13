<?php

namespace App\Exceptions\Administracion;

use App\Exceptions\ApiException;

/** 404: el usuario que se quiere administrar no existe. */
class UsuarioNoEncontrado extends ApiException
{
    public function __construct()
    {
        parent::__construct('El usuario no existe.', 'USUARIO_NO_ENCONTRADO', 404);
    }
}
