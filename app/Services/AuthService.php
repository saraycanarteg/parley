<?php

namespace App\Services;

use App\Contracts\Autenticador;
use App\Contracts\UsuarioRepositorio;
use App\Exceptions\Auth\CuentaDuplicada;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

class AuthService implements Autenticador
{
    public function __construct(private readonly UsuarioRepositorio $usuarios) {}

    public function registrar(string $nombre, string $nombreUsuario, string $email, string $password): User
    {
        if ($this->usuarios->existeEmail($email)) {
            throw new CuentaDuplicada('El correo ya está registrado.');
        }

        if ($this->usuarios->existeNombreUsuario($nombreUsuario)) {
            throw new CuentaDuplicada('El nombre de usuario ya está en uso.');
        }

        try {
            // El modelo cifra la contraseña con bcrypt (cast "hashed")
            return $this->usuarios->crear([
                'nombre' => $nombre,
                'nombre_usuario' => $nombreUsuario,
                'email' => $email,
                'password' => $password,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Otra petición registró lo mismo entre la consulta y el insert: decide la base
            throw new CuentaDuplicada('El correo o el nombre de usuario ya están registrados.');
        }
    }
}
