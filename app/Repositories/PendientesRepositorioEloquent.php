<?php

namespace App\Repositories;

use App\Contracts\PendientesRepositorio;
use App\Models\Mensaje;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Solo lectura. Cuando esté el repositorio de mensajes de Saray, esta consulta puede pasar allá.
 */
class PendientesRepositorioEloquent implements PendientesRepositorio
{
    public function despuesDe(int $usuarioId, array $ultimoSeqPorConversacion, int $limite): Collection
    {
        if ($ultimoSeqPorConversacion === []) {
            return collect();
        }

        return Mensaje::query()
            ->select('mensajes.*')
            // Solo conversaciones donde el usuario sigue: un participante que salió no recibe más
            ->join('participantes', function ($join) use ($usuarioId) {
                $join->on('participantes.conversacion_id', '=', 'mensajes.conversacion_id')
                    ->where('participantes.user_id', $usuarioId)
                    ->whereNull('participantes.salio_en');
            })
            // (conversacion = 5 AND seq > 40) OR (conversacion = 9 AND seq > 3) ...
            // Cada condición usa el índice único (conversacion_id, seq)
            ->where(function (Builder $consulta) use ($ultimoSeqPorConversacion) {
                foreach ($ultimoSeqPorConversacion as $conversacionId => $ultimoSeq) {
                    $consulta->orWhere(fn (Builder $q) => $q
                        ->where('mensajes.conversacion_id', $conversacionId)
                        ->where('mensajes.seq', '>', $ultimoSeq));
                }
            })
            ->orderBy('mensajes.conversacion_id')
            ->orderBy('mensajes.seq')
            ->limit($limite)
            ->get();
    }
}
