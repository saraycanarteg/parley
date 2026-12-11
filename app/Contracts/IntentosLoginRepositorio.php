<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface IntentosLoginRepositorio
{
    /** Anota un intento. El identificador es el correo en minúsculas, tal como se escribió. */
    public function registrar(string $identificador, ?string $ip, bool $exitoso): void;

    /**
     * Cuándo fallaron los intentos desde esa fecha, del más viejo al más nuevo.
     * Los que quedaron atrás de un inicio de sesión exitoso ya no cuentan.
     *
     * @return list<CarbonInterface>
     */
    public function fallidosDesde(string $identificador, CarbonInterface $desde): array;
}
