<?php

namespace App\Services;

use App\Contracts\Autenticador;
use App\Contracts\BitacoraAccesos;
use App\Contracts\EmisorTokens;
use App\Contracts\EstrategiaAutenticacion;
use App\Contracts\LimitadorLogin;
use App\Contracts\RefreshTokenRepositorio;
use App\Contracts\UsuarioRepositorio;
use App\Exceptions\Auth\CredencialesInvalidas;
use App\Exceptions\Auth\CuentaBloqueada;
use App\Exceptions\Auth\CuentaDuplicada;
use App\Exceptions\Auth\CuentaSuspendida;
use App\Exceptions\Auth\SesionVencida;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class AuthService implements Autenticador
{
    public function __construct(
        private readonly UsuarioRepositorio $usuarios,
        private readonly RefreshTokenRepositorio $refrescos,
        private readonly EmisorTokens $tokens,
        private readonly LimitadorLogin $limitador,
        private readonly BitacoraAccesos $bitacora,
        #[Config('jwt.dias_refresco')] private readonly int $diasRefresco = 7,
    ) {}

    public function registrar(string $nombre, string $nombreUsuario, string $email, string $password): User
    {
        if ($this->usuarios->existeEmail($email)) {
            throw new CuentaDuplicada('El correo ya está registrado.');
        }

        if ($this->usuarios->existeNombreUsuario($nombreUsuario)) {
            throw new CuentaDuplicada('El nombre de usuario ya está en uso.');
        }

        try {
            return $this->usuarios->crear([
                'nombre' => $nombre,
                'nombre_usuario' => $nombreUsuario,
                'email' => $email,
                'password' => $password,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new CuentaDuplicada('El correo o el nombre de usuario ya están registrados.');
        }
    }

    public function iniciarSesion(EstrategiaAutenticacion $estrategia, array $credenciales, ?string $ip, ?string $userAgent): array
    {
        $identificador = $estrategia->identificador($credenciales);

        if ($identificador !== null && ($hasta = $this->limitador->bloqueadoHasta($identificador)) !== null) {
            throw new CuentaBloqueada($hasta);
        }

        try {
            $usuario = $estrategia->autenticar($credenciales);
        } catch (CredencialesInvalidas $error) {
            $this->anotarFallo($identificador, $ip);

            throw $error;
        }

        if ($usuario->estaSuspendido()) {
            $this->bitacora->loginFallido($identificador, 'cuenta_suspendida', $ip, $usuario);

            throw new CuentaSuspendida;
        }

        if ($identificador !== null) {
            $this->limitador->registrarExito($identificador, $ip);
        }
        $this->bitacora->loginExitoso($usuario, $estrategia->metodo(), $ip);

        $refresco = Str::random(64);
        $this->refrescos->guardar($usuario, hash('sha256', $refresco), $this->vencimientoRefresco(), $ip, $userAgent);

        return $this->sesion($usuario, $refresco);
    }

    public function renovar(string $tokenRefresco, ?string $ip, ?string $userAgent): array
    {
        $hash = hash('sha256', $tokenRefresco);
        $actual = $this->refrescos->buscarPorHash($hash);

        if ($actual === null || ! $actual->estaVigente()) {
            throw new SesionVencida;
        }

        $usuario = $this->usuarios->buscarPorId($actual->user_id) ?? throw new SesionVencida;

        if ($usuario->estaSuspendido()) {
            $this->refrescos->revocar($hash);

            throw new CuentaSuspendida;
        }

        $nuevo = Str::random(64);
        $rotado = $this->refrescos->rotar($hash, hash('sha256', $nuevo), $this->vencimientoRefresco(), $ip, $userAgent);

        if ($rotado === null) {
            throw new SesionVencida;
        }

        return $this->sesion($usuario, $nuevo);
    }

    public function cerrarSesion(string $tokenRefresco): void
    {
        $this->refrescos->revocar(hash('sha256', $tokenRefresco));
    }

    private function anotarFallo(?string $identificador, ?string $ip): void
    {
        $this->bitacora->loginFallido($identificador, 'credenciales', $ip);

        if ($identificador === null) {
            return;
        }

        $this->limitador->registrarFallo($identificador, $ip);

        if (($hasta = $this->limitador->bloqueadoHasta($identificador)) !== null) {
            $this->bitacora->loginBloqueado($identificador, $hasta, $ip);

            throw new CuentaBloqueada($hasta);
        }
    }

    private function vencimientoRefresco(): CarbonInterface
    {
        return now()->addDays($this->diasRefresco);
    }

    private function sesion(User $usuario, string $tokenRefresco): array
    {
        return [
            'usuario' => $usuario,
            'tokenAcceso' => $this->tokens->emitirAcceso($usuario),
            'tokenRefresco' => $tokenRefresco,
            'expiraEn' => $this->tokens->duracionSegundos(),
        ];
    }
}
