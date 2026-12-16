<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una fila por usuario; se actualiza con upsert al conectar y desconectar (RNF-02)
        Schema::create('sesiones_ws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('en_linea')->default(false);
            $table->timestamp('conectado_en')->nullable();
            $table->timestamp('desconectado_en')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones_ws');
    }
};
