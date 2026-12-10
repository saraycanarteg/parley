<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vencimiento del JWT con el que el usuario se identificó en el WebSocket (RNF-04).
        // Si llega esta hora y no lo renovó, conexiones:cerrar-vencidas cierra sus sockets.
        Schema::table('sesiones_ws', function (Blueprint $table) {
            $table->timestamp('token_expira_en')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('sesiones_ws', function (Blueprint $table) {
            $table->dropColumn('token_expira_en');
        });
    }
};
