<?php

namespace App\Repositories;

use App\Contracts\BuscadorRepositorio;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Búsqueda de texto completo de PostgreSQL sobre el índice GIN mensajes_contenido_busqueda.
 */
class BuscadorRepositorioPostgres implements BuscadorRepositorio
{
    /**
     * Las coincidencias van entre dos caracteres de control (STX y ETX), que no aparecen en un texto
     * normal. Así el cliente escapa el fragmento como texto y después pone el resaltado: el
     * contenido del mensaje nunca se interpreta como HTML.
     */
    public const INICIO_RESALTADO = "\u{2}";

    public const FIN_RESALTADO = "\u{3}";

    public function buscar(int $usuarioId, string $texto, int $limite): Collection
    {
        // Si alguien escribió los marcadores en su mensaje, se quitan antes de resaltar.
        // La subconsulta filtra con el índice y corta en $limite; ts_headline (que es caro) solo se
        // calcula para esas filas. websearch_to_tsquery acepta lo que escribe una persona:
        // varias palabras, "frases entre comillas" y -palabras excluidas.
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
