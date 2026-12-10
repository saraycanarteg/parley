<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface SesionWsRepositorio
{
    /**
     * Ids de los usuarios que la base tiene marcados en línea.
     *
     * @return list<int>
     */
    public function idsEnLinea(): array;

    /**
     * Guarda en una sola transacción quién se conectó y quién se desconectó:
     * upsert en sesiones_ws, ultima_conexion en users y los eventos ws.* de la bitácora.
     *
     * @param  list<int>  $conectados
     * @param  list<int>  $desconectados
     */
    public function registrarCambios(array $conectados, array $desconectados, CarbonInterface $momento): void;

    /**
     * Presencia guardada de los usuarios que existen entre los ids pedidos.
     *
     * @param  list<int>  $usuarioIds
     * @return list<array{usuarioId: int, enLinea: bool, ultimaConexion: ?CarbonInterface}>
     */
    public function estadoDe(array $usuarioIds): array;
}
