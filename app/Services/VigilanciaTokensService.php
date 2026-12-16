<?php

namespace App\Services;

use App\Contracts\CerradorConexiones;
use App\Contracts\EmisorTokens;
use App\Contracts\SesionWsRepositorio;
use App\Contracts\VigilanteTokens;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class VigilanciaTokensService implements VigilanteTokens
{
    public function __construct(
        private readonly EmisorTokens $tokens,
        private readonly SesionWsRepositorio $sesiones,
        private readonly CerradorConexiones $conexiones,
    ) {}

    public function registrar(User $usuario, string $token): void
    {
        $datos = $this->tokens->validar($token);

        if ($datos !== null && $datos['sub'] === $usuario->id) {
            $this->sesiones->registrarVencimientoToken($usuario->id, Carbon::createFromTimestamp($datos['exp']));
        }
    }

    public function cerrarVencidas(): array
    {
        $ahora = Carbon::now();
        $cerrados = [];

        foreach ($this->sesiones->tokensVencidosAntesDe($ahora) as $usuarioId => $vencimiento) {
            try {
                $this->conexiones->cerrarConexionesDe($usuarioId);
            } catch (PresenciaNoDisponible $e) {
                Log::warning('No se pudo cerrar el WebSocket con token vencido', ['usuario' => $usuarioId, 'causa' => $e->getPrevious()?->getMessage()]);

                continue;
            }

            if ($this->sesiones->registrarCierrePorToken($usuarioId, $vencimiento, $ahora)) {
                $cerrados[] = $usuarioId;
            }
        }

        return $cerrados;
    }
}
