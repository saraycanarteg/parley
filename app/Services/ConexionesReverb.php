<?php

namespace App\Services;

use App\Contracts\CerradorConexiones;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use Illuminate\Broadcasting\BroadcastManager;
use Throwable;

class ConexionesReverb implements CerradorConexiones
{
    public function __construct(private readonly BroadcastManager $broadcast) {}

    public function cerrarConexionesDe(int $usuarioId): void
    {
        try {
            $this->broadcast->connection('reverb')->getPusher()->terminateUserConnections((string) $usuarioId);
        } catch (Throwable $e) {
            throw new PresenciaNoDisponible($e);
        }
    }
}
