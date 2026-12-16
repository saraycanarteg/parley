<?php

use App\Contracts\ConversacionRepositorio;
use App\Contracts\VigilanteTokens;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

Broadcast::userRoutes(['prefix' => 'api', 'middleware' => ['api', 'auth:jwt']]);

Broadcast::resolveAuthenticatedUserUsing(function (Request $request): ?array {
    $usuario = $request->user();

    if ($usuario === null) {
        return null;
    }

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

Broadcast::channel('en-linea', fn (User $usuario): array => [
    'id' => $usuario->id,
    'nombre' => $usuario->nombre,
    'nombreUsuario' => $usuario->nombre_usuario,
]);

Broadcast::channel('usuario.{id}', fn (User $usuario, string $id): bool => ctype_digit($id) && $usuario->id === (int) $id);

Broadcast::channel('conversacion.{id}', function (User $usuario, string $id): bool {
    $conversacion = ctype_digit($id) && strlen($id) <= 18 ? app(ConversacionRepositorio::class)->buscar((int) $id) : null;

    return $conversacion !== null && Gate::forUser($usuario)->allows('ver', $conversacion);
});
