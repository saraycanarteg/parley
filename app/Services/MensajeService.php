<?php

namespace App\Services;

use App\Contracts\MensajeRepositorio;
use App\Contracts\Mensajeria;
use App\Events\MensajeNuevo;
use App\Exceptions\Mensajes\BaseDeDatosNoDisponible;
use App\Exceptions\Mensajes\ClientMessageIdEnUso;
use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
use App\Models\Mensaje;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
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
        } catch (UniqueConstraintViolationException) {
            // Dos reintentos llegaron a la vez: el segundo choca con el índice único y devuelve el primero
            return $this->repetido($this->mensajes->porClientMessageId($emisor->id, $clientMessageId), $conversacionId);
        } catch (PDOException $e) {
            // QueryException hereda de PDOException: cubre la consulta que falla y la conexión que no abre
            throw $this->sinBaseDeDatos($e) ? new BaseDeDatosNoDisponible($e) : $e;
        }

        // Solo después del commit: nadie recibe un mensaje que no quedó guardado
        $this->difundir($mensaje);

        return ['mensaje' => $mensaje, 'nuevo' => true];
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

    /**
     * mensaje.nuevo a todos los participantes menos al socket que lo envió (toOthers): ese ya
     * tiene el ACK. Si Reverb no responde, el mensaje igual quedó guardado y los demás lo
     * reciben al sincronizar, así que no se responde con error.
     */
    private function difundir(Mensaje $mensaje): void
    {
        $evento = (new MensajeNuevo($mensaje, $this->mensajes->participantesActivos($mensaje->conversacion_id)))
            ->dontBroadcastToCurrentUser();

        try {
            event($evento);
        } catch (BroadcastException $e) {
            report($e);
        }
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
