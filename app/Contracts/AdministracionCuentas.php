<?php

namespace App\Contracts;

use App\Models\User;

interface AdministracionCuentas
{
    public function listar(?string $texto, int $pagina): array;

    public function suspender(User $administrador, int $usuarioId): array;

    public function reactivar(User $administrador, int $usuarioId): array;
}
