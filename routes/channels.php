<?php

use App\Contracts\VigilanteTokens;
use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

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

    // Se anota hasta cuándo vale el token: si vence sin renovarse, se cierra el socket (RNF-04).
    // realtime.js vuelve a llamar aquí cuando el token se renueva.
    app(VigilanteTokens::class)->registrar($usuario, (string) $request->bearerToken());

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

// Jeancarlo: presencia. Cualquier usuario autenticado entra; los demás ven sus datos públicos.
// Reverb guarda quién está aquí y presencia:sincronizar lo pasa a sesiones_ws cada 30 s.
Broadcast::channel('en-linea', fn (User $usuario): array => [
    'id' => $usuario->id,
    'nombre' => $usuario->nombre,
    'nombreUsuario' => $usuario->nombre_usuario,
]);

// Danny: canal personal. Solo su dueño se suscribe, desde cada uno de sus dispositivos; por aquí
// llegan mensaje.nuevo, mensaje.estado, conversacion.actualizada y cuenta.suspendida.
Broadcast::channel('usuario.{id}', fn (User $usuario, int $id): bool => $usuario->id === $id);

// Danny: canal de la conversación ("escribiendo…" con whisper). Solo sus participantes activos,
// según ConversacionPolicy. Si la conversación no existe, Laravel responde 403.
Broadcast::channel('conversacion.{conversacion}', fn (User $usuario, Conversacion $conversacion): bool => Gate::forUser($usuario)->allows('ver', $conversacion));
