<?php

namespace App\Models;

use App\Enums\TipoConversacion;
use Database\Factories\ConversacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('conversaciones')]
#[Fillable(['tipo', 'nombre', 'creador_id', 'clave_individual'])]
class Conversacion extends Model
{
    /** @use HasFactory<ConversacionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tipo' => TipoConversacion::class,
            'ultimo_seq' => 'integer',
            'ultimo_mensaje_en' => 'datetime',
        ];
    }

    /**
     * Clave única de un chat individual: el mismo par de usuarios siempre da la misma clave.
     */
    public static function claveIndividual(int $usuarioA, int $usuarioB): string
    {
        return min($usuarioA, $usuarioB).':'.max($usuarioA, $usuarioB);
    }

    public function esGrupo(): bool
    {
        return $this->tipo === TipoConversacion::Grupo;
    }

    /** @return HasMany<Participante, $this> */
    public function participantes(): HasMany
    {
        return $this->hasMany(Participante::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'participantes')
            ->withPivot(['entregado_hasta_seq', 'leido_hasta_seq', 'no_leidos', 'unido_en', 'salio_en']);
    }

    /** @return HasMany<Mensaje, $this> */
    public function mensajes(): HasMany
    {
        return $this->hasMany(Mensaje::class);
    }

    /** @return BelongsTo<Mensaje, $this> */
    public function ultimoMensaje(): BelongsTo
    {
        return $this->belongsTo(Mensaje::class, 'ultimo_mensaje_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creador_id');
    }
}
