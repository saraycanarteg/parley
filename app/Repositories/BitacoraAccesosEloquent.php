<?php

namespace App\Repositories;

use App\Contracts\BitacoraAccesos;
use App\Enums\NivelEvento;
use App\Models\EventoSistema;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;

class BitacoraAccesosEloquent implements BitacoraAccesos
{
    public function loginExitoso(User $usuario, string $metodo, ?string $ip): void
    {
        $this->anotar(NivelEvento::Info, 'login.exitoso', "Inició sesión con {$metodo}", $usuario->id, $ip, ['metodo' => $metodo]);
    }

    public function loginFallido(?string $identificador, string $motivo, ?string $ip, ?User $usuario = null): void
    {
        $this->anotar(NivelEvento::Advertencia, 'login.fallido', 'Intento de inicio de sesión rechazado', $usuario?->id, $ip, [
            'identificador' => $identificador,
            'motivo' => $motivo,
        ]);
    }

    public function loginBloqueado(string $identificador, CarbonInterface $hasta, ?string $ip): void
    {
        $this->anotar(NivelEvento::Error, 'login.bloqueado', 'Cuenta bloqueada por intentos fallidos', null, $ip, [
            'identificador' => $identificador,
            'hasta' => $hasta->toIso8601String(),
        ]);
    }

    /** @param  array<string, mixed>  $datos */
    private function anotar(NivelEvento $nivel, string $tipo, string $descripcion, ?int $usuarioId, ?string $ip, array $datos): void
    {
        EventoSistema::create([
            'nivel' => $nivel,
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'user_id' => $usuarioId,
            'ip' => $ip,
            'datos' => $datos,
        ]);

        $nivelLog = match ($nivel) {
            NivelEvento::Info => 'info',
            NivelEvento::Advertencia => 'warning',
            NivelEvento::Error => 'error',
        };

        Log::log($nivelLog, $tipo, ['user_id' => $usuarioId, 'ip' => $ip] + $datos);
    }
}
