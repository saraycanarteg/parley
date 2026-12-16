<?php

namespace App\Contracts;

use App\Models\User;

interface EmisorTokens
{
    public function emitirAcceso(User $usuario): string;

    public function validar(string $token): ?array;

    public function duracionSegundos(): int;
}
