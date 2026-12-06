<?php

namespace App\Models;

use App\Enums\NivelEvento;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('eventos_sistema')]
#[Fillable(['nivel', 'tipo', 'descripcion', 'user_id', 'trace_id', 'ip', 'datos'])]
class EventoSistema extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'nivel' => NivelEvento::class,
            'datos' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
