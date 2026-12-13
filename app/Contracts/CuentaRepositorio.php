<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Cuentas de usuario vistas por el administrador (Danny). */
interface CuentaRepositorio
{
    /**
     * Usuarios por nombre, con filtro opcional por nombre, nombre de usuario o correo.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(?string $texto, int $porPagina, int $pagina): LengthAwarePaginator;

    public function buscarPorId(int $id): ?User;

    /** Marca la cuenta como suspendida ahora. Debe llamarse dentro de una transacción. */
    public function suspender(int $usuarioId): void;

    public function reactivar(int $usuarioId): void;

    /** Revoca los tokens de refresco vigentes. Devuelve cuántos revocó. */
    public function revocarTokens(int $usuarioId): int;
}
