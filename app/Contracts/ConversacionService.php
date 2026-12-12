<?php

namespace App\Contracts;

use App\Models\User;

/** Chats individuales y grupos (RF-03 y RF-05). */
interface ConversacionService
{
    /**
     * Devuelve el chat individual con esa persona; si no existe, lo crea. Nunca hay dos chats
     * entre las mismas personas.
     *
     * @return array{conversacion: array<string, mixed>, nueva: bool}
     */
    public function abrirIndividual(User $usuario, int $otroId): array;
}
