<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioPublicoResource extends JsonResource
{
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
