<?php

namespace App\Contracts;

use App\Enums\EstadoSesion;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CuentaRepositorio
{
    public function listar(?string $texto, ?EstadoSesion $sesion, int $porPagina, int $pagina): LengthAwarePaginator;

    public function buscarPorId(int $id): ?User;

    public function suspender(int $usuarioId): void;

    public function reactivar(int $usuarioId): void;

    public function revocarTokens(int $usuarioId): int;
}
