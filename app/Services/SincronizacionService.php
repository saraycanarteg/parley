<?php

namespace App\Services;

use App\Contracts\PendientesRepositorio;
use App\Contracts\Sincronizador;
use App\Models\Mensaje;
use App\Models\User;

class SincronizacionService implements Sincronizador
{
    public const MAXIMO_MENSAJES = 500;

    public function __construct(private readonly PendientesRepositorio $pendientes) {}

    public function pendientes(User $usuario, array $ultimoSeqPorConversacion): array
    {
        $mensajes = $this->pendientes->despuesDe($usuario->id, $ultimoSeqPorConversacion, self::MAXIMO_MENSAJES + 1);
        $hayMas = $mensajes->count() > self::MAXIMO_MENSAJES;

        return [
            'mensajes' => $mensajes->take(self::MAXIMO_MENSAJES)->map(fn (Mensaje $m) => [
                'id' => $m->id,
                'conversacionId' => $m->conversacion_id,
                'seq' => $m->seq,
                'emisorId' => $m->emisor_id,
                'clientMessageId' => $m->client_message_id,
                'contenido' => $m->contenido,
                'creadoEn' => $m->created_at->toIso8601ZuluString('millisecond'),
            ])->values()->all(),
            'hayMas' => $hayMas,
        ];
    }
}
