<?php

namespace App\Repositories;

use App\Contracts\ConversacionRepositorio;
use App\Enums\TipoConversacion;
use App\Models\Conversacion;
use App\Models\Participante;
use App\Models\User;

class ConversacionRepositorioEloquent implements ConversacionRepositorio
{
    public function buscarPorClave(string $clave): ?Conversacion
    {
        return Conversacion::where('clave_individual', $clave)->first();
    }

    public function crearIndividual(int $usuarioA, int $usuarioB): Conversacion
    {
        $conversacion = Conversacion::create([
            'tipo' => TipoConversacion::Individual,
            'creador_id' => $usuarioA,
            'clave_individual' => Conversacion::claveIndividual($usuarioA, $usuarioB),
        ]);

        $this->insertarParticipantes($conversacion->id, [$usuarioA, $usuarioB]);

        return $conversacion;
    }

    public function crearGrupo(string $nombre, int $creadorId): Conversacion
    {
        return Conversacion::create([
            'tipo' => TipoConversacion::Grupo,
            'nombre' => $nombre,
            'creador_id' => $creadorId,
        ]);
    }

    public function agregarParticipantes(int $conversacionId, array $usuarioIds): void
    {
        $this->insertarParticipantes($conversacionId, $usuarioIds);
    }

    public function usuariosActivos(array $usuarioIds): array
    {
        return User::whereIn('id', $usuarioIds)
            ->whereNull('suspendido_en')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function buscar(int $conversacionId): ?Conversacion
    {
        return Conversacion::find($conversacionId);
    }

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool
    {
        return Participante::where('conversacion_id', $conversacionId)
            ->where('user_id', $usuarioId)
            ->whereNull('salio_en')
            ->exists();
    }

    public function conParticipantes(int $conversacionId): ?Conversacion
    {
        return Conversacion::with([
            'participantes' => fn ($q) => $q->whereNull('salio_en')->orderBy('unido_en')->orderBy('id'),
            'participantes.usuario',
        ])->find($conversacionId);
    }

    public function participantesActivos(int $conversacionId): array
    {
        return Participante::where('conversacion_id', $conversacionId)
            ->whereNull('salio_en')
            ->orderBy('user_id')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** @param  list<int>  $usuarioIds */
    private function insertarParticipantes(int $conversacionId, array $usuarioIds): void
    {
        $ahora = now();

        Participante::insert(array_map(fn (int $id) => [
            'conversacion_id' => $conversacionId,
            'user_id' => $id,
            'unido_en' => $ahora,
        ], $usuarioIds));
    }
}
