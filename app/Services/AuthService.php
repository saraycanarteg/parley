<?php

namespace App\Services;

use App\Contracts\Autenticador;
use App\Contracts\EmisorTokens;
use App\Contracts\EstrategiaAutenticacion;
use App\Contracts\RefreshTokenRepositorio;
use App\Contracts\UsuarioRepositorio;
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
            // El modelo cifra la contraseña con bcrypt (cast "hashed")
            return $this->usuarios->crear([
                'nombre' => $nombre,
                'nombre_usuario' => $nombreUsuario,
                'email' => $email,
                'password' => $password,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Otra petición registró lo mismo entre la consulta y el insert: decide la base
            throw new CuentaDuplicada('El correo o el nombre de usuario ya están registrados.');
        }
    }

    public function iniciarSesion(EstrategiaAutenticacion $estrategia, array $credenciales, ?string $ip, ?string $userAgent): array
    {
        $usuario = $estrategia->autenticar($credenciales);

        // Se revisa después de autenticar: solo quien tiene las credenciales se entera
        if ($usuario->estaSuspendido()) {
            throw new CuentaSuspendida;
        }

        // El token de refresco es aleatorio (no es un JWT) y se guarda solo su hash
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

        // Una cuenta suspendida no renueva, y su token de refresco deja de servir
        if ($usuario->estaSuspendido()) {
            $this->refrescos->revocar($hash);

            throw new CuentaSuspendida;
        }

        // El token cambia en cada uso: el anterior queda revocado
        $nuevo = Str::random(64);
        $rotado = $this->refrescos->rotar($hash, hash('sha256', $nuevo), $this->vencimientoRefresco(), $ip, $userAgent);

        // Otro pedido con el mismo token llegó primero
        if ($rotado === null) {
            throw new SesionVencida;
        }

        return $this->sesion($usuario, $nuevo);
    }

    public function cerrarSesion(string $tokenRefresco): void
    {
        // Si el token no existe o ya estaba revocado, la sesión igual queda cerrada
        $this->refrescos->revocar(hash('sha256', $tokenRefresco));
    }

    private function vencimientoRefresco(): CarbonInterface
    {
        return now()->addDays($this->diasRefresco);
    }

    /** @return array{usuario: User, tokenAcceso: string, tokenRefresco: string, expiraEn: int} */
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
