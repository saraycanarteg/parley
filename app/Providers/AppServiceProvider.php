<?php

namespace App\Providers;

use App\Contracts\EmisorTokens;
use App\Contracts\VerificadorSalud;
use App\Services\JwtService;
use App\Services\SaludService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Interfaz => implementación. Cada uno agrega sus líneas solo en su bloque
     * para no chocar con los demás al fusionar.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        // Saray: base y mensajes
        VerificadorSalud::class => SaludService::class,

        // Dome: identidad y cuentas
        EmisorTokens::class => JwtService::class,

        // Danny: conversaciones, acceso y bitácora

        // Jeancarlo: tiempo real, presencia y estados
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
