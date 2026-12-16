<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversacion_id')->constrained('conversaciones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('entregado_hasta_seq')->default(0);
            $table->unsignedBigInteger('leido_hasta_seq')->default(0);
            $table->unsignedInteger('no_leidos')->default(0);
            $table->timestamp('unido_en')->useCurrent();
            $table->timestamp('salio_en')->nullable();

            $table->unique(['conversacion_id', 'user_id']);
            $table->index(['user_id', 'salio_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participantes');
    }
};
