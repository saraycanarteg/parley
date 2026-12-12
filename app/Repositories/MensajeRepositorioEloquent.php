<?php

namespace App\Repositories;

use App\Contracts\MensajeRepositorio;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Participante;
use Illuminate\Support\Collection;

class MensajeRepositorioEloquent implements MensajeRepositorio
{
    public function bloquearConversacion(int $conversacionId): ?int
    {
        // Igual que PujaService en subastas: el lock serializa los envíos de esta conversación,
        // así dos mensajes a la vez nunca reciben el mismo seq (RNF-02, RNF-06)
        $seq = Conversacion::whereKey($conversacionId)->lockForUpdate()->value('ultimo_seq');

        return $seq === null ? null : (int) $seq;
    }

    public function existeConversacion(int $conversacionId): bool
    {
        return Conversacion::whereKey($conversacionId)->exists();
    }

    public function esParticipanteActivo(int $conversacionId, int $usuarioId): bool
    {
        return Participante::where('conversacion_id', $conversacionId)
            ->where('user_id', $usuarioId)
            ->whereNull('salio_en')
            ->exists();
    }

    public function participantesActivos(int $conversacionId): array
    {
        return Participante::where('conversacion_id', $conversacionId)
            ->whereNull('salio_en')
            ->orderBy('user_id')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function participantesConCursores(int $conversacionId): Collection
    {
        return Participante::where('conversacion_id', $conversacionId)
            ->whereNull('salio_en')
            ->with('usuario:id,nombre,nombre_usuario,color_avatar,foto_url')
            ->orderBy('user_id')
            ->get(['user_id', 'entregado_hasta_seq', 'leido_hasta_seq']);
    }

    public function anteriores(int $conversacionId, ?int $antesDeSeq, int $limite): Collection
    {
        // Recorre el índice único (conversacion_id, seq) de atrás hacia adelante: no hace falta OFFSET
        return Mensaje::where('conversacion_id', $conversacionId)
            ->when($antesDeSeq !== null, fn ($q) => $q->where('seq', '<', $antesDeSeq))
            ->orderByDesc('seq')
            ->limit($limite)
            ->get()
            ->reverse()
            ->values();
    }

    public function porClientMessageId(int $emisorId, string $clientMessageId): ?Mensaje
    {
        return Mensaje::where('emisor_id', $emisorId)->where('client_message_id', $clientMessageId)->first();
    }

    public function crear(int $conversacionId, int $emisorId, int $seq, string $clientMessageId, string $contenido): Mensaje
    {
        return Mensaje::create([
            'conversacion_id' => $conversacionId,
            'emisor_id' => $emisorId,
            'seq' => $seq,
            'client_message_id' => $clientMessageId,
            'contenido' => $contenido,
        ]);
    }

    public function registrarComoUltimo(Mensaje $mensaje): void
    {
        Conversacion::whereKey($mensaje->conversacion_id)->update([
            'ultimo_seq' => $mensaje->seq,
            'ultimo_mensaje_id' => $mensaje->id,
            'ultimo_mensaje_en' => $mensaje->created_at,
        ]);

        $activos = Participante::where('conversacion_id', $mensaje->conversacion_id)->whereNull('salio_en');

        (clone $activos)->where('user_id', '<>', $mensaje->emisor_id)->increment('no_leidos');

        // Quien escribe ya vio la conversación hasta su propio mensaje
        (clone $activos)->where('user_id', $mensaje->emisor_id)->update([
            'entregado_hasta_seq' => $mensaje->seq,
            'leido_hasta_seq' => $mensaje->seq,
            'no_leidos' => 0,
        ]);
    }
}
