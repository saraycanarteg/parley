<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jeancarlo: presencia en línea (sesiones_ws, ultima_conexion y bitácora ws.*)
Schedule::command('presencia:sincronizar')->everyThirtySeconds()->withoutOverlapping();

// Jeancarlo: cierre de WebSockets con token vencido (RNF-04)
Schedule::command('conexiones:cerrar-vencidas')->everyThirtySeconds()->withoutOverlapping();
