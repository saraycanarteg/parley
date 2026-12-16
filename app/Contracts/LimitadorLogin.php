<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface LimitadorLogin
{
    public function bloqueadoHasta(string $identificador): ?CarbonInterface;

    public function registrarFallo(string $identificador, ?string $ip): void;

    public function registrarExito(string $identificador, ?string $ip): void;
}
