<?php

namespace App\Repositories;

use App\Contracts\UsuarioRepositorio;
use App\Models\User;

class UsuarioRepositorioEloquent implements UsuarioRepositorio
{
    public function buscarPorId(int $id): ?User
    {
        return User::find($id);
    }

    public function buscarPorEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function existeEmail(string $email): bool
    {
        return User::where('email', $email)->exists();
    }

    public function existeNombreUsuario(string $nombreUsuario): bool
    {
        return User::where('nombre_usuario', $nombreUsuario)->exists();
    }

    public function crear(array $datos): User
    {
        // refresh() trae los valores por defecto de la base (rol y color del avatar)
        return User::create($datos)->refresh();
    }
}
