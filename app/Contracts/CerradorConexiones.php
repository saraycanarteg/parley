<?php

namespace App\Contracts;

use App\Exceptions\TiempoReal\PresenciaNoDisponible;

/** Cierra en el servidor WebSocket todas las conexiones de un usuario. */
interface CerradorConexiones
{
    /** @throws PresenciaNoDisponible si el servidor WebSocket no responde */
    public function cerrarConexionesDe(int $usuarioId): void;
}
