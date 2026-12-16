<?php

namespace App\Contracts;

use App\Models\User;

interface ConversacionService
{
    public function abrirIndividual(User $usuario, int $otroId): array;

    public function crearGrupo(User $creador, string $nombre, array $participantes): array;

    public function ver(User $usuario, int $conversacionId): array;

    public function agregarParticipantes(User $creador, int $grupoId, array $usuarioIds): array;

    public function retirarParticipante(User $creador, int $grupoId, int $usuarioId): array;

    public function salir(User $usuario, int $grupoId): void;
}
