<?php

namespace App\Repositories;

use App\Contracts\CursoresRepositorio;
use App\Models\Conversacion;
use App\Models\Participante;
use Illuminate\Support\Facades\DB;

class CursoresRepositorioEloquent implements CursoresRepositorio
{
    public function ultimoSeq(int $conversacionId): ?int
    {
        $seq = Conversacion::whereKey($conversacionId)->value('ultimo_seq');

        return $seq === null ? null : (int) $seq;
    }

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool
    {
        return $this->activos($conversacionId)->where('user_id', $usuarioId)->exists();
    }

    public function participantesActivos(int $conversacionId): array
    {
        return $this->activos($conversacionId)->orderBy('user_id')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }

    public function avanzar(int $conversacionId, int $usuarioId, int $entregadoHastaSeq, int $leidoHastaSeq): ?array
    {
        // GREATEST hace que dos peticiones a la vez (o una vieja que llega tarde) no retrocedan
        // el cursor, sin bloquear la fila más que lo que dura esta sentencia (RNF-02)
        $fila = DB::selectOne(<<<'SQL'
            UPDATE participantes
               SET entregado_hasta_seq = GREATEST(entregado_hasta_seq, :entregado1),
                   leido_hasta_seq     = GREATEST(leido_hasta_seq, :leido1),
                   no_leidos           = CASE WHEN :leido2 > 0 THEN 0 ELSE no_leidos END
             WHERE conversacion_id = :conversacion
               AND user_id = :usuario
               AND salio_en IS NULL
               AND (entregado_hasta_seq < :entregado2 OR leido_hasta_seq < :leido3)
         RETURNING entregado_hasta_seq, leido_hasta_seq
        SQL, [
            'entregado1' => $entregadoHastaSeq, 'entregado2' => $entregadoHastaSeq,
            'leido1' => $leidoHastaSeq, 'leido2' => $leidoHastaSeq, 'leido3' => $leidoHastaSeq,
            'conversacion' => $conversacionId, 'usuario' => $usuarioId,
        ]);

        return $fila === null ? null : [
            'entregadoHastaSeq' => (int) $fila->entregado_hasta_seq,
            'leidoHastaSeq' => (int) $fila->leido_hasta_seq,
        ];
    }

    public function cursoresDe(int $conversacionId, int $usuarioId): array
    {
        $participante = $this->activos($conversacionId)->where('user_id', $usuarioId)
            ->firstOrFail(['entregado_hasta_seq', 'leido_hasta_seq']);

        return [
            'entregadoHastaSeq' => $participante->entregado_hasta_seq,
            'leidoHastaSeq' => $participante->leido_hasta_seq,
        ];
    }

    private function activos(int $conversacionId)
    {
        return Participante::where('conversacion_id', $conversacionId)->whereNull('salio_en');
    }
}
