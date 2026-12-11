<?php

namespace App\Services;

use App\Contracts\EstrategiaAutenticacion;
use App\Contracts\UsuarioRepositorio;
use App\Exceptions\Auth\CredencialesInvalidas;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AutenticacionCorreo implements EstrategiaAutenticacion
{
    public function __construct(private readonly UsuarioRepositorio $usuarios) {}

    public function metodo(): string
    {
        return 'correo';
    }

    public function identificador(array $credenciales): ?string
    {
        return mb_strtolower($credenciales['email']);
    }

    public function autenticar(array $credenciales): User
    {
        $usuario = $this->usuarios->buscarPorEmail($credenciales['email']);

        // Las cuentas creadas solo con Google no tienen contraseña: check() devuelve false
        if ($usuario === null || ! Hash::check($credenciales['password'], $usuario->password)) {
            throw new CredencialesInvalidas;
        }

        return $usuario;
    }
}
