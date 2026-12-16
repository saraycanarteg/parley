<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('mensajes')]
#[Fillable(['conversacion_id', 'emisor_id', 'seq', 'client_message_id', 'contenido'])]
class Mensaje extends Model
{
    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected function casts(): array
    {
        return [
            'seq' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function paraCliente(): array
    {
        return [
            'id' => $this->id,
            'conversacionId' => $this->conversacion_id,
            'seq' => $this->seq,
            'emisorId' => $this->emisor_id,
            'clientMessageId' => $this->client_message_id,
            'contenido' => $this->contenido,
            'creadoEn' => $this->created_at->toIso8601ZuluString('millisecond'),
        ];
    }

    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(Conversacion::class);
    }

    public function emisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emisor_id');
    }
}
