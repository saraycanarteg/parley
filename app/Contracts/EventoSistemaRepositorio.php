<?php

namespace App\Contracts;

use App\Models\EventoSistema;

/** Acceso a la tabla eventos_sistema (bitácora). */
interface EventoSistemaRepositorio
{
    /** @param  array{nivel: string, tipo: string, descripcion: string, user_id: ?int, trace_id: ?string, ip: ?string, datos: array<string, mixed>}  $datos */
    public function guardar(array $datos): EventoSistema;
}
