<?php

namespace App\Repositories;

use App\Contracts\BandejaRepositorio;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BandejaRepositorioEloquent implements BandejaRepositorio
{
    /** La vista previa solo necesita el comienzo del mensaje. */
    public const LARGO_VISTA_PREVIA = 120;

    public function conversacionesDe(int $usuarioId): Collection
    {
        return DB::table('participantes as p')
            ->join('conversaciones as c', 'c.id', '=', 'p.conversacion_id')
            // Último mensaje y quién lo escribió
            ->leftJoin('mensajes as m', 'm.id', '=', 'c.ultimo_mensaje_id')
            ->leftJoin('users as e', 'e.id', '=', 'm.emisor_id')
            // En un chat individual, la otra persona
            ->leftJoin('participantes as po', function (JoinClause $join) {
                $join->on('po.conversacion_id', '=', 'c.id')
                    ->on('po.user_id', '<>', 'p.user_id')
                    ->where('c.tipo', '=', 'INDIVIDUAL');
            })
            ->leftJoin('users as o', 'o.id', '=', 'po.user_id')
            ->where('p.user_id', $usuarioId)
            ->whereNull('p.salio_en')
            ->select([
                'c.id', 'c.tipo', 'c.nombre', 'c.ultimo_seq', 'c.created_at',
                'p.no_leidos', 'p.leido_hasta_seq',
                'm.id as mensaje_id', 'm.seq as mensaje_seq', 'm.emisor_id as mensaje_emisor_id',
                'm.created_at as mensaje_creado_en', 'e.nombre as mensaje_emisor_nombre',
                'o.id as otro_id', 'o.nombre as otro_nombre', 'o.nombre_usuario as otro_nombre_usuario',
                'o.color_avatar as otro_color_avatar', 'o.foto_url as otro_foto_url',
            ])
            ->selectRaw('LEFT(m.contenido, ?) as mensaje_contenido', [self::LARGO_VISTA_PREVIA])
            // Los chats sin mensajes se ordenan por cuándo se crearon
            ->orderByRaw('COALESCE(c.ultimo_mensaje_en, c.created_at) DESC')
            ->orderByDesc('c.id')
            ->get();
    }
}
