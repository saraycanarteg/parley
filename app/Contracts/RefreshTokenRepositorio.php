<?php

namespace App\Contracts;

use App\Models\RefreshToken;
use App\Models\User;
use Carbon\CarbonInterface;

interface RefreshTokenRepositorio
{
    /** Recibe el hash SHA-256: el token en claro nunca llega a la base. */
    public function guardar(User $usuario, string $hash, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): RefreshToken;
}
