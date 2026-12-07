<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bitácora consultable por el administrador (RF-09)
        Schema::create('eventos_sistema', function (Blueprint $table) {
            $table->id();
            $table->string('nivel', 12)->default('INFO');
            // Por ejemplo: login.exitoso, login.fallido, ws.conectado, acceso.denegado
            $table->string('tipo', 60);
            $table->string('descripcion')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('trace_id', 36)->nullable();
            $table->string('ip', 45)->nullable();
            $table->jsonb('datos')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['tipo', 'created_at']);
            $table->index(['nivel', 'created_at']);
            $table->index('user_id');
        });

        DB::statement("ALTER TABLE eventos_sistema ADD CONSTRAINT eventos_sistema_nivel_check CHECK (nivel IN ('INFO', 'ADVERTENCIA', 'ERROR'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_sistema');
    }
};
