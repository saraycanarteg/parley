<?php

namespace App\Contracts;

use App\Enums\EstadoSesion;
use App\Models\User;

interface AdministracionCuentas
{
    public function listar(?string $texto, ?EstadoSesion $sesion, int $pagina): array;

    public function suspender(User $administrador, int $usuarioId): array;

    public function reactivar(User $administrador, int $usuarioId): array;
}
