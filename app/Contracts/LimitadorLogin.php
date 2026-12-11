<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

/** Bloqueo de 15 minutos tras 5 intentos fallidos en 10 minutos (RNF-05). */
interface LimitadorLogin
{
    /** Hasta cuándo no se puede intentar, o null si se puede. */
    public function bloqueadoHasta(string $identificador): ?CarbonInterface;

    public function registrarFallo(string $identificador, ?string $ip): void;

    /** Un inicio de sesión exitoso borra la cuenta de fallos anteriores. */
    public function registrarExito(string $identificador, ?string $ip): void;
}
