<?php

namespace App\Contracts;

use App\Models\User;

interface UsuarioRepositorio
{
    public function buscarPorId(int $id): ?User;

    public function buscarPorEmail(string $email): ?User;

    public function existeEmail(string $email): bool;

    public function existeNombreUsuario(string $nombreUsuario): bool;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): User;
}
