<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Búsqueda por palabra clave (GET /api/mensajes/buscar). La consulta usa exactamente esta
        // expresión, así PostgreSQL usa el índice en vez de recorrer todos los mensajes.
        // "spanish" reduce cada palabra a su raíz: "reuniones" encuentra "reunión".
        DB::statement("CREATE INDEX mensajes_contenido_busqueda ON mensajes USING GIN (to_tsvector('spanish', contenido))");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS mensajes_contenido_busqueda');
    }
};
