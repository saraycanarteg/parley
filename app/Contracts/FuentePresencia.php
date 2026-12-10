<?php

namespace App\Contracts;

use App\Exceptions\TiempoReal\PresenciaNoDisponible;

/**
 * Quién está conectado ahora mismo según el servidor WebSocket (canal presence-en-linea).
 */
interface FuentePresencia
{
    public const CANAL = 'presence-en-linea';

    /**
     * Ids de los usuarios suscritos al canal de presencia.
     *
     * @return list<int>
     *
     * @throws PresenciaNoDisponible si el servidor WebSocket no responde
     */
    public function usuariosConectados(): array;
}
