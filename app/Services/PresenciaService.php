<?php

namespace App\Services;

use App\Contracts\ConsultaPresencia;
use App\Contracts\FuentePresencia;
use App\Contracts\SesionWsRepositorio;
use App\Contracts\SincronizadorPresencia;
use Illuminate\Support\Carbon;

/**
 * Mantiene sesiones_ws al día con lo que Reverb sabe de verdad.
 *
 * Reverb no avisa a Laravel cuando alguien entra o sale del canal de presencia,
 * así que el comando presencia:sincronizar llama a este servicio cada 30 s.
 */
class PresenciaService implements ConsultaPresencia, SincronizadorPresencia
{
    /** Máximo de usuarios por consulta: alcanza para una lista de chats o un grupo. */
    public const MAXIMO_USUARIOS = 100;

    public function __construct(
        private readonly FuentePresencia $fuente,
        private readonly SesionWsRepositorio $sesiones,
    ) {}

    public function sincronizar(): array
    {
        // Si Reverb no responde, la excepción sale antes de tocar la base:
        // no se marca a todos como desconectados por una falla de red
        $ahora = $this->fuente->usuariosConectados();
        $antes = $this->sesiones->idsEnLinea();

        $conectados = array_values(array_diff($ahora, $antes));
        $desconectados = array_values(array_diff($antes, $ahora));

        $this->sesiones->registrarCambios($conectados, $desconectados, Carbon::now());

        return ['conectados' => $conectados, 'desconectados' => $desconectados];
    }

    public function estadoDe(array $usuarioIds): array
    {
        $ids = array_slice(array_values(array_unique($usuarioIds)), 0, self::MAXIMO_USUARIOS);

        if ($ids === []) {
            return [];
        }

        return array_map(fn (array $estado) => [
            ...$estado,
            // ISO 8601 en UTC, igual que el timestamp de los eventos
            'ultimaConexion' => $estado['ultimaConexion']?->toIso8601ZuluString(),
        ], $this->sesiones->estadoDe($ids));
    }
}
