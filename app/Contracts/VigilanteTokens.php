<?php

namespace App\Contracts;

use App\Models\User;

interface VigilanteTokens
{
    public function registrar(User $usuario, string $token): void;

    public function cerrarVencidas(): array;
}
