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
    // Los mensajes no se editan: solo tienen created_at, con milisegundos
    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected function casts(): array
    {
        return [
            'seq' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Forma en que el cliente recibe un mensaje: en el ACK, en mensaje.nuevo, en el historial
     * y en la sincronización.
     *
     * @return array{id: int, conversacionId: int, seq: int, emisorId: int, clientMessageId: string, contenido: string, creadoEn: string}
     */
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

    /** @return BelongsTo<Conversacion, $this> */
    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(Conversacion::class);
    }

    /** @return BelongsTo<User, $this> */
    public function emisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emisor_id');
    }
}
