<?php

namespace App\Services;

use App\Contracts\MensajeRepositorio;
use App\Contracts\Mensajeria;
use App\Exceptions\Mensajes\BaseDeDatosNoDisponible;
use App\Exceptions\Mensajes\ClientMessageIdEnUso;
use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
use App\Models\Mensaje;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\LostConnectionDetector;
use Illuminate\Database\UniqueConstraintViolationException;
use PDOException;

/**
 * Envío de mensajes con garantías ACID (RF-06, RNF-06).
 *
 * En una sola transacción: se bloquea la conversación, se asigna seq = ultimo_seq + 1, se guarda
 * el mensaje y se actualizan el último mensaje y los no leídos. O pasa todo, o no pasa nada.
 */
class MensajeService implements Mensajeria
{
    public function __construct(
        private readonly MensajeRepositorio $mensajes,
        private readonly ConnectionInterface $db,
    ) {}

    public function enviar(User $emisor, int $conversacionId, string $clientMessageId, string $contenido): array
    {
        try {
            // Reintento del mismo envío (por ejemplo, el ACK se perdió): no se duplica
            $previo = $this->mensajes->porClientMessageId($emisor->id, $clientMessageId);

            if ($previo !== null) {
                return $this->repetido($previo, $conversacionId);
            }

            $mensaje = $this->db->transaction(
                fn () => $this->guardar($emisor, $conversacionId, $clientMessageId, $contenido),
            );

            return ['mensaje' => $mensaje, 'nuevo' => true];
        } catch (UniqueConstraintViolationException) {
            // Dos reintentos llegaron a la vez: el segundo choca con el índice único y devuelve el primero
            return $this->repetido($this->mensajes->porClientMessageId($emisor->id, $clientMessageId), $conversacionId);
        } catch (PDOException $e) {
            // QueryException hereda de PDOException: cubre la consulta que falla y la conexión que no abre
            throw $this->sinBaseDeDatos($e) ? new BaseDeDatosNoDisponible($e) : $e;
        }
    }

    private function guardar(User $emisor, int $conversacionId, string $clientMessageId, string $contenido): Mensaje
    {
        $ultimoSeq = $this->mensajes->bloquearConversacion($conversacionId) ?? throw new ConversacionNoEncontrada;

        if (! $this->mensajes->esParticipanteActivo($conversacionId, $emisor->id)) {
            throw new NoEsParticipante;
        }

        $mensaje = $this->mensajes->crear($conversacionId, $emisor->id, $ultimoSeq + 1, $clientMessageId, $contenido);
        $this->mensajes->registrarComoUltimo($mensaje);

        return $mensaje;
    }

    /** @return array{mensaje: Mensaje, nuevo: bool} */
    private function repetido(?Mensaje $mensaje, int $conversacionId): array
    {
        if ($mensaje === null || $mensaje->conversacion_id !== $conversacionId) {
            throw new ClientMessageIdEnUso;
        }

        return ['mensaje' => $mensaje, 'nuevo' => false];
    }

    /** La base no respondió: no se pudo conectar (SQLSTATE 08), se está apagando (57P) o se cortó. */
    private function sinBaseDeDatos(PDOException $e): bool
    {
        $estado = (string) ($e->errorInfo[0] ?? $e->getCode());

        return str_starts_with($estado, '08')
            || str_starts_with($estado, '57P')
            || (new LostConnectionDetector)->causedByLostConnection($e);
    }
}
