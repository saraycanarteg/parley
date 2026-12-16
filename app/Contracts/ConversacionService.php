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

    /**
     * Solo el creador. Agrega a quienes no están y reincorpora a quienes habían salido; avisa a todos
     * los miembros con conversacion.actualizada.
     *
     * @param  list<int>  $usuarioIds
     * @return array<string, mixed> el grupo actualizado
     */
    public function agregarParticipantes(User $creador, int $grupoId, array $usuarioIds): array;

    /**
     * Solo el creador; para dejar el grupo él mismo usa salir(). Avisa a los miembros y a quien sale.
     *
     * @return array<string, mixed> el grupo actualizado
     */
    public function retirarParticipante(User $creador, int $grupoId, int $usuarioId): array;

    /** Cualquier miembro. Si sale el creador, el grupo pasa al miembro más antiguo. */
    public function salir(User $usuario, int $grupoId): void;
}
