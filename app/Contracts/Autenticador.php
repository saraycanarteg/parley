<?php

namespace App\Contracts;

use App\Exceptions\Auth\CuentaDuplicada;
use App\Models\User;

interface Autenticador
{
    /**
     * Crea una cuenta con correo y contraseña.
     *
     * @throws CuentaDuplicada
     */
    public function registrar(string $nombre, string $nombreUsuario, string $email, string $password): User;
}
