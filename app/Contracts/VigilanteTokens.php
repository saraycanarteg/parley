<?php

namespace App\Contracts;

use App\Models\User;

interface VigilanteTokens
{
    /** Anota hasta cuándo vale el JWT con el que el usuario se identificó en el WebSocket. */
    public function registrar(User $usuario, string $token): void;

    /**
     * Cierra los WebSockets de quienes tienen el token vencido y no lo renovaron.
     *
     * @return list<int> ids de los usuarios desconectados
     */
    public function cerrarVencidas(): array;
}
