<?php

namespace App\Contracts;

use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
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

    /**
     * La conversación con sus participantes activos.
     *
     * @return array<string, mixed>
     *
     * @throws ConversacionNoEncontrada si no existe (404)
     * @throws NoEsParticipante si el usuario no está en ella (403)
     */
    public function ver(User $usuario, int $conversacionId): array;
}
