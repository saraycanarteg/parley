<?php

namespace App\Contracts;

use App\Models\User;
use Carbon\CarbonInterface;

interface BitacoraAccesos
{
    public function loginExitoso(User $usuario, string $metodo, ?string $ip): void;

    public function loginFallido(?string $identificador, string $motivo, ?string $ip, ?User $usuario = null): void;

    public function loginBloqueado(string $identificador, CarbonInterface $hasta, ?string $ip): void;
}
