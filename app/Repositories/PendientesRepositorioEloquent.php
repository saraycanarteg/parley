<?php

namespace App\Repositories;

use App\Contracts\PendientesRepositorio;
use App\Models\Mensaje;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PendientesRepositorioEloquent implements PendientesRepositorio
{
    public function despuesDe(int $usuarioId, array $ultimoSeqPorConversacion, int $limite): Collection
    {
        if ($ultimoSeqPorConversacion === []) {
            return collect();
        }

        return Mensaje::query()
            ->select('mensajes.*')
            ->join('participantes', function ($join) use ($usuarioId) {
                $join->on('participantes.conversacion_id', '=', 'mensajes.conversacion_id')
                    ->where('participantes.user_id', $usuarioId)
                    ->whereNull('participantes.salio_en');
            })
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
