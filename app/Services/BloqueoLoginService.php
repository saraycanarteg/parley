<?php

namespace App\Services;

use App\Contracts\IntentosLoginRepositorio;
use App\Contracts\LimitadorLogin;
use Carbon\CarbonInterface;

/**
 * Cinco intentos fallidos dentro de 10 minutos bloquean los siguientes por 15 minutos,
 * contados desde el quinto fallo. Lo que se bloquea es el correo, no la IP.
 */
class BloqueoLoginService implements LimitadorLogin
{
    private const MAXIMO_FALLOS = 5;

    private const VENTANA_MINUTOS = 10;

    private const BLOQUEO_MINUTOS = 15;

    public function __construct(private readonly IntentosLoginRepositorio $intentos) {}

    public function bloqueadoHasta(string $identificador): ?CarbonInterface
    {
        // Un fallo más viejo que ventana + bloqueo ya no puede mantener un bloqueo activo
        $desde = now()->subMinutes(self::VENTANA_MINUTOS + self::BLOQUEO_MINUTOS);
        $fallos = $this->intentos->fallidosDesde($identificador, $desde);

        $hasta = null;

        // Cada fallo que cierra un grupo de cinco dentro de la ventana empieza un bloqueo
        for ($i = self::MAXIMO_FALLOS - 1; $i < count($fallos); $i++) {
            $primero = $fallos[$i - (self::MAXIMO_FALLOS - 1)];

            if ($primero->diffInSeconds($fallos[$i], true) <= self::VENTANA_MINUTOS * 60) {
                $hasta = $fallos[$i]->copy()->addMinutes(self::BLOQUEO_MINUTOS);
            }
        }

        return $hasta?->isFuture() ? $hasta : null;
    }

    public function registrarFallo(string $identificador, ?string $ip): void
    {
        $this->intentos->registrar($identificador, $ip, false);
    }

    public function registrarExito(string $identificador, ?string $ip): void
    {
        $this->intentos->registrar($identificador, $ip, true);
    }
}
