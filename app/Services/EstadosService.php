<?php

namespace App\Services;

use App\Contracts\CursoresRepositorio;
use App\Contracts\MarcadorEstados;
use App\Events\EstadoMensaje;
use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
use App\Models\User;

/**
 * Estados de los mensajes con un cursor por participante (RF-07): en vez de una fila por
 * mensaje y por lector, cada participante guarda hasta qué seq recibió y hasta cuál leyó.
 */
class EstadosService implements MarcadorEstados
{
    public function __construct(private readonly CursoresRepositorio $cursores) {}

    public function marcarEntregado(User $usuario, int $conversacionId, int $hastaSeq): array
    {
        return $this->avanzar($usuario, $conversacionId, $hastaSeq, leido: false);
    }

    public function marcarLeido(User $usuario, int $conversacionId, int $hastaSeq): array
    {
        // Leer implica haber recibido: el repositorio avanza los dos cursores
        return $this->avanzar($usuario, $conversacionId, $hastaSeq, leido: true);
    }

    /** @return array{conversacionId: int, entregadoHastaSeq: int, leidoHastaSeq: int} */
    private function avanzar(User $usuario, int $conversacionId, int $hastaSeq, bool $leido): array
    {
        $ultimoSeq = $this->cursores->ultimoSeq($conversacionId) ?? throw new ConversacionNoEncontrada;

        if (! $this->cursores->esParticipanteActivo($conversacionId, $usuario->id)) {
            throw new NoEsParticipante;
        }

        // No se puede marcar un mensaje que todavía no existe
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

        // Sin cambios (petición repetida o atrasada): se responde lo que ya estaba guardado
        $cursores ??= $this->cursores->cursoresDe($conversacionId, $usuario->id);

        return ['conversacionId' => $conversacionId, ...$cursores];
    }
}
