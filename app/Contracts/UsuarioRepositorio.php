<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UsuarioRepositorio
{
    public function buscarPorId(int $id): ?User;

    public function buscarPorEmail(string $email): ?User;

    public function existeEmail(string $email): bool;

    public function existeNombreUsuario(string $nombreUsuario): bool;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): User;

    /** @return Collection<int, User> */
    public function buscar(string $texto, int $excluirId, int $limite): Collection;
}
