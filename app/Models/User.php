<?php

namespace App\Models;

use App\Enums\ColorAvatar;
use App\Enums\RolUsuario;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['nombre', 'nombre_usuario', 'email', 'password', 'google_id', 'foto_url', 'color_avatar', 'mensaje_estado'])]
#[Hidden(['password', 'google_id'])]
class User extends Authenticatable
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rol' => RolUsuario::class,
            'color_avatar' => ColorAvatar::class,
            'suspendido_en' => 'datetime',
            'ultima_conexion' => 'datetime',
        ];
    }

    public function participaciones(): HasMany
    {
        return $this->hasMany(Participante::class);
    }

    public function conversaciones(): BelongsToMany
    {
        return $this->belongsToMany(Conversacion::class, 'participantes')
            ->withPivot(['entregado_hasta_seq', 'leido_hasta_seq', 'no_leidos', 'unido_en', 'salio_en']);
    }

    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class);
    }

    public function esAdministrador(): bool
    {
        return $this->rol === RolUsuario::Administrador;
    }

    public function estaSuspendido(): bool
    {
        return $this->suspendido_en !== null;
    }
}
