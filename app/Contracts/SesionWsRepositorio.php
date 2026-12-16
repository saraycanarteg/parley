<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface SesionWsRepositorio
{
    public function idsEnLinea(): array;

    public function registrarCambios(array $conectados, array $desconectados, CarbonInterface $momento): void;

    public function estadoDe(array $usuarioIds): array;

    public function registrarVencimientoToken(int $usuarioId, CarbonInterface $expiraEn): void;

    public function tokensVencidosAntesDe(CarbonInterface $momento): array;

    public function registrarCierrePorToken(int $usuarioId, CarbonInterface $vencimiento, CarbonInterface $momento): bool;
}
