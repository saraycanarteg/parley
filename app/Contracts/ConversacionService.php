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

    /**
     * Crea el grupo y sus participantes en una sola transacción (RNF-06): se guarda todo o nada.
     * Quien lo crea queda como creador y participante; con él, el grupo tiene 3 o más personas.
     *
     * @param  list<int>  $participantes  ids de las demás personas
     * @return array<string, mixed>
     */
    public function crearGrupo(User $creador, string $nombre, array $participantes): array;
}
