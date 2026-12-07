<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de la propia cuenta. Para mostrar a OTROS usuarios no usar este (incluye el correo).
 *
 * @mixin User
 */
class UsuarioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'nombreUsuario' => $this->nombre_usuario,
            'email' => $this->email,
            'rol' => $this->rol->value,
            'colorAvatar' => $this->color_avatar->value,
            'fotoUrl' => $this->foto_url,
            'mensajeEstado' => $this->mensaje_estado,
        ];
    }
}
