<?php

namespace App\Contracts;

use App\Exceptions\Auth\CredencialesInvalidas;
use App\Exceptions\Auth\CuentaBloqueada;
use App\Exceptions\Auth\CuentaDuplicada;
use App\Exceptions\Auth\CuentaSuspendida;
use App\Exceptions\Auth\SesionVencida;
use App\Models\User;

interface Autenticador
{
    /**
     * Crea una cuenta con correo y contraseña.
     *
     * @throws CuentaDuplicada
     */
    public function registrar(string $nombre, string $nombreUsuario, string $email, string $password): User;

    /**
     * Identifica al usuario con la estrategia dada y le entrega sus tokens.
     *
     * @param  array<string, mixed>  $credenciales
     * @return array{usuario: User, tokenAcceso: string, tokenRefresco: string, expiraEn: int}
     *
     * @throws CredencialesInvalidas|CuentaBloqueada|CuentaSuspendida
     */
    public function iniciarSesion(EstrategiaAutenticacion $estrategia, array $credenciales, ?string $ip, ?string $userAgent): array;

    /**
     * Cambia un token de refresco por una sesión nueva. El token usado deja de servir.
     *
     * @return array{usuario: User, tokenAcceso: string, tokenRefresco: string, expiraEn: int}
     *
     * @throws SesionVencida|CuentaSuspendida
     */
    public function renovar(string $tokenRefresco, ?string $ip, ?string $userAgent): array;

    /** Revoca el token de refresco. No falla si el token no existe. */
    public function cerrarSesion(string $tokenRefresco): void;
}
