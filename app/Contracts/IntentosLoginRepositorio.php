<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface IntentosLoginRepositorio
{
    public function registrar(string $identificador, ?string $ip, bool $exitoso): void;

    public function fallidosDesde(string $identificador, CarbonInterface $desde): array;
}
