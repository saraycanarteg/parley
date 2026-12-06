<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversaciones', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 12);
            // Solo grupos
            $table->string('nombre', 80)->nullable();
            $table->foreignId('creador_id')->nullable()->constrained('users')->nullOnDelete();
            // "idMenor:idMayor" en chats individuales: impide dos chats entre las mismas personas
            $table->string('clave_individual', 41)->nullable()->unique();
            // Último seq asignado; se lee con lockForUpdate al enviar (RNF-06)
            $table->unsignedBigInteger('ultimo_seq')->default(0);
            // La llave foránea se agrega al crear la tabla mensajes
            $table->unsignedBigInteger('ultimo_mensaje_id')->nullable();
            $table->timestamp('ultimo_mensaje_en')->nullable()->index();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE conversaciones ADD CONSTRAINT conversaciones_tipo_check CHECK (tipo IN ('INDIVIDUAL', 'GRUPO'))");
        DB::statement("ALTER TABLE conversaciones ADD CONSTRAINT conversaciones_nombre_grupo_check CHECK (tipo = 'INDIVIDUAL' OR nombre IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('conversaciones');
    }
};
