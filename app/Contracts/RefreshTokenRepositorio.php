<?php

namespace App\Contracts;

use App\Models\RefreshToken;
use App\Models\User;
use Carbon\CarbonInterface;

interface RefreshTokenRepositorio
{
    public function guardar(User $usuario, string $hash, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): RefreshToken;

    public function buscarPorHash(string $hash): ?RefreshToken;

    public function rotar(string $hashActual, string $hashNuevo, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): ?RefreshToken;

    public function revocar(string $hash): bool;
}
