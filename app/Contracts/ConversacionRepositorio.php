<?php

namespace App\Contracts;

use App\Models\Conversacion;

/** Acceso a las tablas conversaciones y participantes (Danny). */
interface ConversacionRepositorio
{
    /** El chat individual con esa clave ("idMenor:idMayor"), si ya existe. */
    public function buscarPorClave(string $clave): ?Conversacion;

    /**
     * Crea el chat individual y sus dos participantes. Debe llamarse dentro de una transacción.
     * Si otra petición ya lo creó, la restricción única de clave_individual lanza
     * UniqueConstraintViolationException.
     */
    public function crearIndividual(int $usuarioA, int $usuarioB): Conversacion;

    /** Crea el grupo, sin participantes. Debe llamarse dentro de una transacción. */
    public function crearGrupo(string $nombre, int $creadorId): Conversacion;

    /**
     * Agrega participantes a la conversación. Debe llamarse dentro de una transacción.
     *
     * @param  list<int>  $usuarioIds
     */
    public function agregarParticipantes(int $conversacionId, array $usuarioIds): void;

    /**
     * De esos ids, los de usuarios que existen y no están suspendidos.
     *
     * @param  list<int>  $usuarioIds
     * @return list<int>
     */
    public function usuariosActivos(array $usuarioIds): array;

    public function buscar(int $conversacionId): ?Conversacion;

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool;

    /** La conversación con sus participantes activos (y sus usuarios), o null si no existe. */
    public function conParticipantes(int $conversacionId): ?Conversacion;

    /**
     * Bloquea la fila de la conversación hasta el fin de la transacción (lockForUpdate), para que dos
     * cambios de participantes del mismo grupo no se pisen. Devuelve null si no existe.
     */
    public function bloquear(int $conversacionId): ?Conversacion;

    /**
     * Agrega a quienes no están y reincorpora a quienes habían salido. Sus cursores empiezan en el
     * último seq: así los mensajes viejos no les cuentan como no leídos ni bajan los ticks de los
     * demás. Debe llamarse dentro de una transacción, con la conversación bloqueada.
     *
     * @param  list<int>  $usuarioIds
     * @return list<int> los que entraron (sin los que ya estaban)
     */
    public function incorporar(int $conversacionId, array $usuarioIds): array;

    /** Marca la salida (salio_en). Devuelve false si no estaba en la conversación. */
    public function marcarSalida(int $conversacionId, int $usuarioId): bool;

    public function cambiarCreador(int $conversacionId, int $usuarioId): void;

    /** El participante activo más antiguo (para heredar el grupo), o null si no queda nadie. */
    public function participanteMasAntiguo(int $conversacionId): ?int;

    /** @return list<int> ids de quienes siguen en la conversación */
    public function participantesActivos(int $conversacionId): array;
}
