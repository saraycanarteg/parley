<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Http\UploadedFile;

interface GestorPerfil
{
    /**
     * Cambia solo lo que llegue: nombre, mensajeEstado y colorAvatar. El nombre de usuario,
     * el correo y el rol no se editan desde aquí.
     *
     * @param  array{nombre?: string, mensajeEstado?: string|null, colorAvatar?: string}  $cambios
     */
    public function actualizar(User $usuario, array $cambios): User;

    /** Guarda la foto y borra la anterior si la había subido el usuario. */
    public function cambiarFoto(User $usuario, UploadedFile $foto): User;
}
