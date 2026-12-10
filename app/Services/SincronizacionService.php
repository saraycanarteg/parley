<?php

namespace App\Services;

use App\Contracts\PendientesRepositorio;
use App\Contracts\Sincronizador;
use App\Models\Mensaje;
use App\Models\User;

/**
 * Sincronización de pendientes al reconectar (RNF-07, falacia 1.1.4).
 *
 * Mientras el WebSocket estuvo caído no llegaron eventos. Al volver, el cliente dice hasta
 * qué seq tiene cada conversación y aquí se le devuelve lo que falta, en orden.
 */
class SincronizacionService implements Sincronizador
{
    public const MAXIMO_MENSAJES = 500;

    public function __construct(private readonly PendientesRepositorio $pendientes) {}

    public function pendientes(User $usuario, array $ultimoSeqPorConversacion): array
    {
        // Se pide uno más para saber si quedó algo afuera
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
            // Si hay más, el cliente vuelve a llamar con el último seq que recibió
            'hayMas' => $hayMas,
        ];
    }
}
