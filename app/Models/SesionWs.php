<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('sesiones_ws')]
#[Fillable(['user_id', 'en_linea', 'conectado_en', 'desconectado_en'])]
class SesionWs extends Model
{
    public const CREATED_AT = null;

    protected function casts(): array
    {
        return [
            'en_linea' => 'boolean',
            'conectado_en' => 'datetime',
            'desconectado_en' => 'datetime',
            'token_expira_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
