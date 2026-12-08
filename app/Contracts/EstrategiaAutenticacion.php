<?php

namespace App\Contracts;

use App\Exceptions\Auth\CredencialesInvalidas;
use App\Models\User;

/**
 * Patrón Strategy: cada forma de iniciar sesión (correo, Google) dice quién es el usuario.
 * Lo que viene después (suspensión y tokens) es igual para todas y lo hace AuthService.
 */
interface EstrategiaAutenticacion
{
    /**
     * @param  array<string, mixed>  $credenciales
     *
     * @throws CredencialesInvalidas
     */
    public function autenticar(array $credenciales): User;
}
