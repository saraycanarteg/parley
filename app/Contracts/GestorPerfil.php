<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Http\UploadedFile;

interface GestorPerfil
{
    public function actualizar(User $usuario, array $cambios): User;

    public function cambiarFoto(User $usuario, UploadedFile $foto): User;
}
