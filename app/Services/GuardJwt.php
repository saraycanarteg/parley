<?php

namespace App\Services;

use App\Contracts\EmisorTokens;
use App\Contracts\UsuarioRepositorio;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Guard "jwt": identifica al usuario por el token de la cabecera Authorization: Bearer.
 * Devolver null hace que el middleware auth:jwt responda 401.
 */
class GuardJwt
{
    public function __construct(
        private readonly EmisorTokens $tokens,
        private readonly UsuarioRepositorio $usuarios,
    ) {}

    public function __invoke(Request $request): ?User
    {
        $token = $request->bearerToken();
        $datos = $token ? $this->tokens->validar($token) : null;

        if ($datos === null) {
            return null;
        }

        $usuario = $this->usuarios->buscarPorId($datos['sub']);

        // Una cuenta suspendida pierde el acceso aunque su token siga vigente
        return $usuario?->estaSuspendido() ? null : $usuario;
    }
}
