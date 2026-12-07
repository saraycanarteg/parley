<?php

namespace App\Services;

use App\Contracts\Autenticador;
use App\Contracts\EmisorTokens;
use App\Contracts\EstrategiaAutenticacion;
use App\Contracts\RefreshTokenRepositorio;
use App\Contracts\UsuarioRepositorio;
use App\Exceptions\Auth\CuentaDuplicada;
use App\Exceptions\Auth\CuentaSuspendida;
use App\Models\User;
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
        $this->refrescos->guardar($usuario, hash('sha256', $refresco), now()->addDays($this->diasRefresco), $ip, $userAgent);

        return [
            'usuario' => $usuario,
            'tokenAcceso' => $this->tokens->emitirAcceso($usuario),
            'tokenRefresco' => $refresco,
            'expiraEn' => $this->tokens->duracionSegundos(),
        ];
    }
}
