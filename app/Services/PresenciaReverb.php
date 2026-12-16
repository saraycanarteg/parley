<?php

namespace App\Services;

use App\Contracts\FuentePresencia;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use Illuminate\Broadcasting\BroadcastManager;
use Throwable;

class PresenciaReverb implements FuentePresencia
{
    public function __construct(private readonly BroadcastManager $broadcast) {}

    public function usuariosConectados(): array
    {
        try {
            $respuesta = $this->broadcast->connection('reverb')->getPusher()->getPresenceUsers(self::CANAL);
        } catch (Throwable $e) {
            throw new PresenciaNoDisponible($e);
        }

        return array_values(array_unique(array_map(
            fn (object $usuario) => (int) $usuario->id,
            $respuesta->users ?? [],
        )));
    }
}
