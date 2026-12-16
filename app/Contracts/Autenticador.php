<?php

namespace App\Contracts;

use App\Models\User;

interface Autenticador
{
    public function registrar(string $nombre, string $nombreUsuario, string $email, string $password): User;

    public function iniciarSesion(EstrategiaAutenticacion $estrategia, array $credenciales, ?string $ip, ?string $userAgent): array;

    public function renovar(string $tokenRefresco, ?string $ip, ?string $userAgent): array;

    public function cerrarSesion(string $tokenRefresco): void;
}
