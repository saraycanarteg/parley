<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intentos_login', function (Blueprint $table) {
            $table->id();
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
