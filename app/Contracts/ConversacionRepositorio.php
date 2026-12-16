<?php

namespace App\Contracts;

use App\Models\Conversacion;

interface ConversacionRepositorio
{
    public function buscarPorClave(string $clave): ?Conversacion;

    public function crearIndividual(int $usuarioA, int $usuarioB): Conversacion;

    public function crearGrupo(string $nombre, int $creadorId): Conversacion;

    public function agregarParticipantes(int $conversacionId, array $usuarioIds): void;

    public function usuariosActivos(array $usuarioIds): array;

    public function buscar(int $conversacionId): ?Conversacion;

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool;

    public function conParticipantes(int $conversacionId): ?Conversacion;

    public function bloquear(int $conversacionId): ?Conversacion;

    public function incorporar(int $conversacionId, array $usuarioIds): array;

    public function marcarSalida(int $conversacionId, int $usuarioId): bool;

    public function cambiarCreador(int $conversacionId, int $usuarioId): void;

    public function participanteMasAntiguo(int $conversacionId): ?int;

    public function participantesActivos(int $conversacionId): array;
}
