<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('participantes', timestamps: false)]
#[Fillable(['conversacion_id', 'user_id', 'entregado_hasta_seq', 'leido_hasta_seq', 'no_leidos', 'unido_en', 'salio_en'])]
class Participante extends Model
{
    protected function casts(): array
    {
        return [
            'entregado_hasta_seq' => 'integer',
            'leido_hasta_seq' => 'integer',
            'no_leidos' => 'integer',
            'unido_en' => 'datetime',
            'salio_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<Conversacion, $this> */
    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(Conversacion::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
