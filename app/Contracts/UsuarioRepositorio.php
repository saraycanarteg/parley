<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UsuarioRepositorio
{
    public function buscarPorId(int $id): ?User;

    public function buscarPorEmail(string $email): ?User;

    public function buscarPorGoogleId(string $googleId): ?User;

    public function existeEmail(string $email): bool;

    public function existeNombreUsuario(string $nombreUsuario): bool;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): User;

    /** @param array<string, mixed> $datos Columnas de la tabla users. */
    public function actualizar(User $usuario, array $datos): User;

    /** Vincula la cuenta de Google a un usuario que ya existía. La foto solo se usa si no tenía una. */
    public function vincularGoogle(User $usuario, string $googleId, ?string $fotoUrl): User;

    /** @return Collection<int, User> */
    public function buscar(string $texto, int $excluirId, int $limite): Collection;
}
