<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

/*
| Autorización de canales privados y de presencia (Broadcast::channel).
| - usuario.{id} y conversacion.{id}: Danny (política de participante).
| - en-linea (presencia): Jeancarlo.
*/

// Jeancarlo: identificación del usuario en la conexión (POST /api/broadcasting/user-auth).
// Con esto Reverb sabe quién está detrás de cada socket, aunque no esté en ningún canal.
Broadcast::userRoutes(['prefix' => 'api', 'middleware' => ['api', 'auth:jwt']]);

// El guard jwt ya rechaza los tokens inválidos y las cuentas suspendidas (401).
Broadcast::resolveAuthenticatedUserUsing(function (Request $request): ?array {
    /** @var User|null $usuario */
    $usuario = $request->user();

    if ($usuario === null) {
        return null; // Laravel responde 403
    }

    return [
        'id' => (string) $usuario->id,
        'user_info' => [
            'nombre' => $usuario->nombre,
            'nombreUsuario' => $usuario->nombre_usuario,
            'fotoUrl' => $usuario->foto_url,
            'colorAvatar' => $usuario->color_avatar?->value,
        ],
    ];
});
