<?php

namespace App\Repositories;

use App\Contracts\EventoSistemaRepositorio;
use App\Models\EventoSistema;

class EventoSistemaRepositorioEloquent implements EventoSistemaRepositorio
{
    public function guardar(array $datos): EventoSistema
    {
        return EventoSistema::create($datos);
    }
}
