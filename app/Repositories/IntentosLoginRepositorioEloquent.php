<?php

namespace App\Repositories;

use App\Contracts\IntentosLoginRepositorio;
use App\Models\IntentoLogin;
use Carbon\CarbonInterface;

class IntentosLoginRepositorioEloquent implements IntentosLoginRepositorio
{
    public function registrar(string $identificador, ?string $ip, bool $exitoso): void
    {
        IntentoLogin::create(['identificador' => $identificador, 'ip' => $ip, 'exitoso' => $exitoso]);
    }

    public function fallidosDesde(string $identificador, CarbonInterface $desde): array
    {
        $ultimoExito = IntentoLogin::where('identificador', $identificador)->where('exitoso', true)->max('created_at');

        return IntentoLogin::where('identificador', $identificador)
            ->where('exitoso', false)
            ->where('created_at', '>=', $desde)
            ->when($ultimoExito !== null, fn ($consulta) => $consulta->where('created_at', '>', $ultimoExito))
            ->orderBy('created_at')
            ->get(['created_at'])
            ->map(fn (IntentoLogin $intento) => $intento->created_at)
            ->all();
    }
}
