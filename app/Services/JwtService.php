<?php

namespace App\Services;

use App\Contracts\EmisorTokens;
use App\Enums\RolUsuario;
use App\Models\User;
use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Container\Attributes\Config;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

/**
 * Tokens de acceso JWT firmados con HS256. Llevan sub (id del usuario), rol y exp.
 */
class JwtService implements EmisorTokens
{
    private const ALGORITMO = 'HS256';

    /** 256 bits */
    private const BYTES_MINIMOS = 32;

    public function __construct(
        #[Config('jwt.secret')] private readonly ?string $secreto,
        #[Config('jwt.minutos_acceso')] private readonly int $minutos = 15,
    ) {}

    public function emitirAcceso(User $usuario): string
    {
        $ahora = now()->getTimestamp();

        return JWT::encode([
            'sub' => (string) $usuario->getKey(),
            // Un modelo recién creado todavía no tiene el valor por defecto de la base
            'rol' => ($usuario->rol ?? RolUsuario::Usuario)->value,
            'iat' => $ahora,
            'exp' => $ahora + $this->duracionSegundos(),
        ], $this->clave(), self::ALGORITMO);
    }

    public function duracionSegundos(): int
    {
        return $this->minutos * 60;
    }

    public function validar(string $token): ?array
    {
        $clave = new Key($this->clave(), self::ALGORITMO);

        // La librería usa el mismo reloj que la app (y que las pruebas)
        JWT::$timestamp = now()->getTimestamp();

        try {
            $datos = JWT::decode($token, $clave);
        } catch (UnexpectedValueException|DomainException|InvalidArgumentException) {
            return null;
        } finally {
            JWT::$timestamp = null;
        }

        if (! isset($datos->sub, $datos->rol, $datos->exp)) {
            return null;
        }

        return [
            'sub' => (int) $datos->sub,
            'rol' => (string) $datos->rol,
            'exp' => (int) $datos->exp,
        ];
    }

    private function clave(): string
    {
        if (strlen((string) $this->secreto) < self::BYTES_MINIMOS) {
            throw new RuntimeException('JWT_SECRET falta o tiene menos de 32 caracteres. Revisa el .env.example.');
        }

        return $this->secreto;
    }
}
