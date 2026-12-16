<?php

namespace App\Exceptions\Conversaciones;

use App\Exceptions\ApiException;
use App\Http\Requests\CrearGrupoRequest;

class GrupoLleno extends ApiException
{
    public function __construct(int $libres)
    {
        $maximo = CrearGrupoRequest::MAXIMO_MIEMBROS;

        parent::__construct(
            $libres === 0
                ? "El grupo ya tiene {$maximo} miembros, el máximo."
                : "Un grupo tiene hasta {$maximo} miembros: puedes agregar {$libres} más.",
            'GRUPO_LLENO',
            422,
        );
    }
}
