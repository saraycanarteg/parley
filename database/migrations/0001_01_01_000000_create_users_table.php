<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            // Se guarda en minúsculas para que la unicidad no dependa de mayúsculas
            $table->string('nombre_usuario', 30)->unique();
            $table->string('email')->unique();
            // Nulo en cuentas creadas solo con Google
            $table->string('password')->nullable();
            $table->string('google_id')->nullable()->unique();
            $table->string('foto_url')->nullable();
            $table->string('color_avatar', 10)->default('limon');
            $table->string('mensaje_estado', 140)->nullable();
            $table->string('rol', 20)->default('USUARIO');
            $table->timestamp('suspendido_en')->nullable();
            $table->timestamp('ultima_conexion')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK (rol IN ('USUARIO', 'ADMINISTRADOR'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_color_avatar_check CHECK (color_avatar IN ('limon', 'rosa', 'menta', 'cielo'))");

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
