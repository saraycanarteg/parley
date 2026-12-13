<?php

namespace App\Contracts;

use App\Models\User;

/** Administración de cuentas: listar, suspender y reactivar (RF-03). Solo para administradores. */
interface AdministracionCuentas
{
    /** @return array{usuarios: list<array<string, mixed>>, pagina: int, porPagina: int, total: int, ultimaPagina: int} */
    public function listar(?string $texto, int $pagina): array;

    /**
     * Suspende la cuenta: revoca sus tokens de refresco, le avisa con cuenta.suspendida y cierra sus
     * WebSockets en Reverb. Si ya estaba suspendida no hace nada.
     *
     * @return array<string, mixed> la cuenta actualizada
     */
    public function suspender(User $administrador, int $usuarioId): array;

    /** @return array<string, mixed> la cuenta actualizada */
    public function reactivar(User $administrador, int $usuarioId): array;
}
