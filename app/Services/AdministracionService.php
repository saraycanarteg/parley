<?php

namespace App\Services;

use App\Contracts\AdministracionCuentas;
use App\Contracts\CerradorConexiones;
use App\Contracts\CuentaRepositorio;
use App\Contracts\RegistroEventos;
use App\Enums\EstadoSesion;
use App\Events\CuentaSuspendida;
use App\Exceptions\Administracion\SuspenderAdministrador;
use App\Exceptions\Administracion\SuspenderseASiMismo;
use App\Exceptions\Administracion\UsuarioNoEncontrado;
use App\Exceptions\TiempoReal\PresenciaNoDisponible;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\ConnectionInterface;

class AdministracionService implements AdministracionCuentas
{
    public const POR_PAGINA = 20;

    public function __construct(
        private readonly CuentaRepositorio $cuentas,
        private readonly CerradorConexiones $conexiones,
        private readonly RegistroEventos $bitacora,
        private readonly ConnectionInterface $db,
    ) {}

    public function listar(?string $texto, ?EstadoSesion $sesion, int $pagina): array
    {
        $paginas = $this->cuentas->listar($texto, $sesion, self::POR_PAGINA, $pagina);

        return [
            'usuarios' => collect($paginas->items())->map(fn (User $u) => $this->formato($u))->all(),
            'pagina' => $paginas->currentPage(),
            'porPagina' => $paginas->perPage(),
            'total' => $paginas->total(),
            'ultimaPagina' => $paginas->lastPage(),
        ];
    }

    public function suspender(User $administrador, int $usuarioId): array
    {
        $usuario = $this->cuentas->buscarPorId($usuarioId) ?? throw new UsuarioNoEncontrado;

        if ($usuario->id === $administrador->id) {
            throw new SuspenderseASiMismo;
        }

        if ($usuario->esAdministrador()) {
            throw new SuspenderAdministrador;
        }

        if ($usuario->estaSuspendido()) {
            return $this->formato($usuario);
        }

        $revocados = $this->db->transaction(function () use ($usuario) {
            $this->cuentas->suspender($usuario->id);

            return $this->cuentas->revocarTokens($usuario->id);
        });

        $this->bitacora->advertencia('cuenta.suspendida', "Suspendió la cuenta de @{$usuario->nombre_usuario}", $administrador->id, [
            'usuarioId' => $usuario->id,
            'tokensRevocados' => $revocados,
        ]);

        $this->avisar($usuario->id);
        $this->cerrarConexiones($usuario->id);

        return $this->formato($this->cuentas->buscarPorId($usuario->id));
    }

    public function reactivar(User $administrador, int $usuarioId): array
    {
        $usuario = $this->cuentas->buscarPorId($usuarioId) ?? throw new UsuarioNoEncontrado;

        if ($usuario->estaSuspendido()) {
            $this->cuentas->reactivar($usuario->id);
            $this->bitacora->info('cuenta.reactivada', "Reactivó la cuenta de @{$usuario->nombre_usuario}", $administrador->id, [
                'usuarioId' => $usuario->id,
            ]);
        }

        return $this->formato($this->cuentas->buscarPorId($usuario->id));
    }

    private function avisar(int $usuarioId): void
    {
        try {
            event(new CuentaSuspendida($usuarioId));
        } catch (BroadcastException $e) {
            report($e);
        }
    }

    private function cerrarConexiones(int $usuarioId): void
    {
        try {
            $this->conexiones->cerrarConexionesDe($usuarioId);
        } catch (PresenciaNoDisponible $e) {
            $this->bitacora->error('ws.cierre_fallido', 'No se pudieron cerrar los WebSockets de una cuenta suspendida', $usuarioId, [
                'motivo' => $e->getPrevious()?->getMessage(),
            ]);
        }
    }

    private function formato(User $usuario): array
    {
        return [
            'id' => $usuario->id,
            'nombre' => $usuario->nombre,
            'nombreUsuario' => $usuario->nombre_usuario,
            'email' => $usuario->email,
            'rol' => $usuario->rol->value,
            'colorAvatar' => $usuario->color_avatar->value,
            'fotoUrl' => $usuario->foto_url,
            'suspendidoEn' => $usuario->suspendido_en?->clone()->utc()->toIso8601ZuluString('millisecond'),
            'ultimaConexion' => $usuario->ultima_conexion?->clone()->utc()->toIso8601ZuluString('millisecond'),
            'creadoEn' => $usuario->created_at?->clone()->utc()->toIso8601ZuluString('millisecond'),
        ];
    }
}
