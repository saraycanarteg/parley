<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lo que se puede mostrar de OTRO usuario: sin correo ni rol.
 *
 * @mixin User
 */
class UsuarioPublicoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'nombreUsuario' => $this->nombre_usuario,
            'colorAvatar' => $this->color_avatar->value,
            'fotoUrl' => $this->foto_url,
        ];
    }
}
