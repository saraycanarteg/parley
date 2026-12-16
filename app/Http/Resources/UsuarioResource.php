<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioResource extends JsonResource
{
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
