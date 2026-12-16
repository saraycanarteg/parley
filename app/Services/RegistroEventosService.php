<?php

namespace App\Services;

use App\Contracts\EventoSistemaRepositorio;
use App\Contracts\RegistroEventos;
use App\Enums\NivelEvento;
use App\Http\Middleware\AsignarTraceId;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class RegistroEventosService implements RegistroEventos
{
    public function __construct(
        private readonly EventoSistemaRepositorio $eventos,
        private readonly Request $request,
        private readonly ConnectionInterface $db,
    ) {}

    public function registrar(NivelEvento $nivel, string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void
    {
        $traceId = AsignarTraceId::actual();
        $ip = $this->request->ip();

        $this->escribirLog($this->nivelDeLog($nivel), $tipo.': '.$descripcion, [
            'usuarioId' => $usuarioId,
            'ip' => $ip,
            ...$datos,
        ]);

        try {
            $this->db->transaction(fn () => $this->eventos->guardar([
                'nivel' => $nivel->value,
                'tipo' => Str::limit($tipo, 60, ''),
                'descripcion' => Str::limit($descripcion, 254, '…'),
                'user_id' => $usuarioId,
                'trace_id' => $traceId,
                'ip' => $ip,
                'datos' => $datos,
            ]));
        } catch (Throwable $e) {
            $this->escribirLog('error', 'bitacora.no_guardada: '.$e->getMessage(), ['tipo' => $tipo]);
        }
    }

    private function escribirLog(string $nivel, string $mensaje, array $contexto): void
    {
        try {
            Log::channel('parley')->log($nivel, $mensaje, $contexto);
        } catch (Throwable) {
        }
    }

    public function info(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void
    {
        $this->registrar(NivelEvento::Info, $tipo, $descripcion, $usuarioId, $datos);
    }

    public function advertencia(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void
    {
        $this->registrar(NivelEvento::Advertencia, $tipo, $descripcion, $usuarioId, $datos);
    }

    public function error(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void
    {
        $this->registrar(NivelEvento::Error, $tipo, $descripcion, $usuarioId, $datos);
    }

    private function nivelDeLog(NivelEvento $nivel): string
    {
        return match ($nivel) {
            NivelEvento::Info => 'info',
            NivelEvento::Advertencia => 'warning',
            NivelEvento::Error => 'error',
        };
    }
}
