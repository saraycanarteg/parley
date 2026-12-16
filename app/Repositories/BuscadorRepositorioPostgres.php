<?php

namespace App\Repositories;

use App\Contracts\BuscadorRepositorio;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BuscadorRepositorioPostgres implements BuscadorRepositorio
{
    public const INICIO_RESALTADO = "\u{2}";

    public const FIN_RESALTADO = "\u{3}";

    public function buscar(int $usuarioId, string $texto, int $limite): Collection
    {
        $filas = DB::select(<<<'SQL'
            SELECT r.*,
                   ts_headline('spanish', translate(r.contenido, chr(2) || chr(3), ''), websearch_to_tsquery('spanish', :texto2),
                               'StartSel=' || chr(2) || ', StopSel=' || chr(3) || ', MaxFragments=1, MaxWords=18, MinWords=6')
                       AS fragmento
              FROM (
                    SELECT m.id, m.conversacion_id, m.seq, m.emisor_id, m.contenido, m.created_at,
                           e.nombre AS emisor_nombre, c.tipo, c.nombre AS grupo_nombre, o.nombre AS otro_nombre
                      FROM mensajes m
                      JOIN participantes p ON p.conversacion_id = m.conversacion_id
                                          AND p.user_id = :usuario1
                                          AND p.salio_en IS NULL
                      JOIN conversaciones c ON c.id = m.conversacion_id
                      JOIN users e ON e.id = m.emisor_id
                      LEFT JOIN participantes po ON c.tipo = 'INDIVIDUAL'
                                                AND po.conversacion_id = c.id
                                                AND po.user_id <> :usuario2
                      LEFT JOIN users o ON o.id = po.user_id
                     WHERE to_tsvector('spanish', m.contenido) @@ websearch_to_tsquery('spanish', :texto1)
                     ORDER BY m.created_at DESC, m.id DESC
                     LIMIT :limite
                   ) r
             ORDER BY r.created_at DESC, r.id DESC
        SQL, [
            'texto1' => $texto, 'texto2' => $texto,
            'usuario1' => $usuarioId, 'usuario2' => $usuarioId,
            'limite' => $limite,
        ]);

        return collect($filas);
    }
}
