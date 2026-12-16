<?php

namespace App\Contracts;

use App\Exceptions\TiempoReal\PresenciaNoDisponible;

interface SincronizadorPresencia
{
    /**
     * Compara la base con los usuarios que Reverb tiene en el canal de presencia y guarda la diferencia.
     *
     * @return array{conectados: list<int>, desconectados: list<int>}
     *
     * @throws PresenciaNoDisponible si Reverb no responde (no se cambia nada)
     */
    public function sincronizar(): array;
}
