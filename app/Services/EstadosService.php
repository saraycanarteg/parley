<?php

namespace App\Services;

use App\Contracts\CursoresRepositorio;
use App\Contracts\MarcadorEstados;
use App\Events\EstadoMensaje;
use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
use App\Models\User;

class EstadosService implements MarcadorEstados
{
    public function __construct(private readonly CursoresRepositorio $cursores) {}

    public function marcarEntregado(User $usuario, int $conversacionId, int $hastaSeq): array
    {
        return $this->avanzar($usuario, $conversacionId, $hastaSeq, leido: false);
    }

    public function marcarLeido(User $usuario, int $conversacionId, int $hastaSeq): array
    {
        return $this->avanzar($usuario, $conversacionId, $hastaSeq, leido: true);
    }

    private function avanzar(User $usuario, int $conversacionId, int $hastaSeq, bool $leido): array
    {
        $ultimoSeq = $this->cursores->ultimoSeq($conversacionId) ?? throw new ConversacionNoEncontrada;

        if (! $this->cursores->esParticipanteActivo($conversacionId, $usuario->id)) {
            throw new NoEsParticipante;
        }

        $seq = min($hastaSeq, $ultimoSeq);

        $cursores = $this->cursores->avanzar($conversacionId, $usuario->id, $seq, $leido ? $seq : 0);

        if ($cursores !== null) {
            broadcast(new EstadoMensaje(
                $conversacionId,
                $usuario->id,
                $cursores['entregadoHastaSeq'],
                $cursores['leidoHastaSeq'],
                $this->cursores->participantesActivos($conversacionId),
            ))->toOthers();
        }

        $cursores ??= $this->cursores->cursoresDe($conversacionId, $usuario->id);

        return ['conversacionId' => $conversacionId, ...$cursores];
    }
}
