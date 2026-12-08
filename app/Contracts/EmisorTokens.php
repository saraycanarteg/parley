<?php

namespace App\Contracts;

use App\Models\User;

interface EmisorTokens
{
    /** Token de acceso firmado para este usuario. */
    public function emitirAcceso(User $usuario): string;

    /**
     * Datos del token, o null si la firma no es válida, ya venció o está mal formado.
     *
     * @return array{sub: int, rol: string, exp: int}|null
     */
    public function validar(string $token): ?array;

    /** Segundos de vida de un token de acceso recién emitido. */
    public function duracionSegundos(): int;
}
