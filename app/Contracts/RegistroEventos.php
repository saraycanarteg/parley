<?php

namespace App\Contracts;

use App\Enums\NivelEvento;

/**
 * Bitácora del sistema (RF-09): guarda cada evento en eventos_sistema y en el log "parley", con el
 * traceId de la petición.
 *
 *     $bitacora->info('grupo.creado', 'Creó el grupo "Distribuidas"', $usuario->id, ['conversacionId' => 7]);
 *     $bitacora->advertencia('acceso.denegado', 'Intentó ver un chat ajeno', $usuario->id);
 *
 * Los tipos van en minúsculas con punto: modulo.accion (login.exitoso, ws.conectado, cuenta.suspendida…).
 * Nunca lanza excepciones: si la base no responde, queda solo en el log y la acción sigue.
 */
interface RegistroEventos
{
    /** @param  array<string, mixed>  $datos */
    public function registrar(NivelEvento $nivel, string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;

    /** @param  array<string, mixed>  $datos */
    public function info(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;

    /** @param  array<string, mixed>  $datos */
    public function advertencia(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;

    /** @param  array<string, mixed>  $datos */
    public function error(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;
}
