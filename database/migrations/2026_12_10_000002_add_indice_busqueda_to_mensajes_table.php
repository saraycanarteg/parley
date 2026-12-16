<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE INDEX mensajes_contenido_busqueda ON mensajes USING GIN (to_tsvector('spanish', contenido))");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS mensajes_contenido_busqueda');
    }
};
