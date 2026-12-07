<?php

namespace App\Contracts;

use App\Models\User;

interface UsuarioRepositorio
{
    public function buscarPorId(int $id): ?User;
}
