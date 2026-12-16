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
    /** Cómo se llama la forma de entrar, para la bitácora: "correo" o "google". */
    public function metodo(): string;

    /**
     * Con qué se cuentan los intentos fallidos (el correo escrito), o null si no hay nada que adivinar.
     *
     * @param  array<string, mixed>  $credenciales
     */
    public function identificador(array $credenciales): ?string;

    /**
     * @param  array<string, mixed>  $credenciales
     *
     * @throws CredencialesInvalidas
     */
    public function autenticar(array $credenciales): User;
}
