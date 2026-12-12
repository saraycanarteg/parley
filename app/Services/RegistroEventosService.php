<?php

namespace App\Services;

use App\Contracts\EventoSistemaRepositorio;
use App\Contracts\RegistroEventos;
use App\Enums\NivelEvento;
use App\Http\Middleware\AsignarTraceId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Bitácora en la base (eventos_sistema) y en el log "parley" (RF-09, observabilidad). */
class RegistroEventosService implements RegistroEventos
{
    public function __construct(
        private readonly EventoSistemaRepositorio $eventos,
        private readonly Request $request,
    ) {}

    public function registrar(NivelEvento $nivel, string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void
    {
        $traceId = AsignarTraceId::actual();
        $ip = $this->request->ip();

        Log::channel('parley')->log($this->nivelDeLog($nivel), $tipo.': '.$descripcion, [
            'usuarioId' => $usuarioId,
            'ip' => $ip,
            ...$datos,
        ]);

        try {
            $this->eventos->guardar([
                'nivel' => $nivel->value,
                'tipo' => Str::limit($tipo, 60, ''),
                'descripcion' => Str::limit($descripcion, 254, '…'),
                'user_id' => $usuarioId,
                'trace_id' => $traceId,
                'ip' => $ip,
                'datos' => $datos,
            ]);
        } catch (Throwable $e) {
            // La bitácora nunca tumba la acción que se está registrando: queda al menos en el log
            Log::channel('parley')->error('bitacora.no_guardada: '.$e->getMessage(), ['tipo' => $tipo]);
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
