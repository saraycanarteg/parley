<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('refresh_tokens')]
#[Fillable(['user_id', 'token_hash', 'expira_en', 'revocado_en', 'reemplazado_por_id', 'ip', 'user_agent'])]
#[Hidden(['token_hash'])]
class RefreshToken extends Model
{
    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
            'revocado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function estaVigente(): bool
    {
        return $this->revocado_en === null && $this->expira_en->isFuture();
    }
}
