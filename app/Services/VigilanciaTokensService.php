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

/**
 * Cierre de WebSockets con token vencido (RNF-04).
 *
 * Un WebSocket abierto no vuelve a mandar el JWT: si el token vence, la conexión seguiría
 * viva. Por eso se anota el vencimiento al identificarse (y al renovar), y el comando
 * conexiones:cerrar-vencidas cierra cada 30 s las que pasaron su hora: se cierran a los
 * 60 s o menos de vencer.
 */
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
                // Se deja anotado: la próxima vuelta lo intenta otra vez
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
