<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mensajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversacion_id')->constrained('conversaciones')->cascadeOnDelete();
            $table->foreignId('emisor_id')->constrained('users')->cascadeOnDelete();
            // Orden total dentro de la conversación (1, 2, 3...)
            $table->unsignedBigInteger('seq');
            // UUID que genera el cliente; reintentar el mismo envío no lo duplica
            $table->uuid('client_message_id');
            $table->text('contenido');
            $table->timestamp('created_at', 3)->useCurrent();

            $table->unique(['conversacion_id', 'seq']);
            $table->unique(['emisor_id', 'client_message_id']);
        });

        DB::statement('ALTER TABLE mensajes ADD CONSTRAINT mensajes_contenido_check CHECK (char_length(contenido) BETWEEN 1 AND 2000)');

        Schema::table('conversaciones', function (Blueprint $table) {
            $table->foreign('ultimo_mensaje_id')->references('id')->on('mensajes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conversaciones', function (Blueprint $table) {
            $table->dropForeign(['ultimo_mensaje_id']);
        });

        Schema::dropIfExists('mensajes');
    }
};
