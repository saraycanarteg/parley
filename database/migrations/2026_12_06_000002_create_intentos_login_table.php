<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bloqueo de 15 min tras 5 intentos fallidos en 10 min (RNF-05)
        Schema::create('intentos_login', function (Blueprint $table) {
            $table->id();
            // Correo o nombre de usuario en minúsculas, tal como se intentó
            $table->string('identificador');
            $table->string('ip', 45)->nullable();
            $table->boolean('exitoso');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['identificador', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intentos_login');
    }
};
