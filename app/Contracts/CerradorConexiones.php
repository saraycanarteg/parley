<?php

namespace App\Contracts;

interface CerradorConexiones
{
    public function cerrarConexionesDe(int $usuarioId): void;
}
