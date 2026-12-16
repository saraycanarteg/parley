<?php

namespace App\Services;

use App\Contracts\ConsultaPresencia;
use App\Contracts\FuentePresencia;
use App\Contracts\SesionWsRepositorio;
use App\Contracts\SincronizadorPresencia;
use Illuminate\Support\Carbon;

class PresenciaService implements ConsultaPresencia, SincronizadorPresencia
{
    public const MAXIMO_USUARIOS = 100;

    public function __construct(
        private readonly FuentePresencia $fuente,
        private readonly SesionWsRepositorio $sesiones,
    ) {}

    public function sincronizar(): array
    {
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
            'ultimaConexion' => $estado['ultimaConexion']?->toIso8601ZuluString(),
        ], $this->sesiones->estadoDe($ids));
    }
}
