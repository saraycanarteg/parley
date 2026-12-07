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
}
