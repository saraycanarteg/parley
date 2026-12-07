<?php

namespace App\Repositories;

use App\Contracts\RefreshTokenRepositorio;
use App\Models\RefreshToken;
use App\Models\User;
use Carbon\CarbonInterface;

class RefreshTokenRepositorioEloquent implements RefreshTokenRepositorio
{
    public function guardar(User $usuario, string $hash, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): RefreshToken
    {
        return RefreshToken::create([
            'user_id' => $usuario->id,
            'token_hash' => $hash,
            'expira_en' => $expiraEn,
            'ip' => $ip,
            // La columna admite 255 caracteres
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
        ]);
    }
}
