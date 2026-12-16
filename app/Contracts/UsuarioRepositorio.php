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

    public function crear(array $datos): User;

    public function actualizar(User $usuario, array $datos): User;

    public function vincularGoogle(User $usuario, string $googleId, ?string $fotoUrl): User;

    public function buscar(string $texto, int $excluirId, int $limite): Collection;
}
