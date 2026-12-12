<?php

namespace App\Services;

use App\Contracts\BuscadorRepositorio;
use App\Contracts\MensajeRepositorio;
use App\Contracts\Mensajeria;
use App\Events\MensajeNuevo;
use App\Exceptions\Mensajes\BaseDeDatosNoDisponible;
use App\Exceptions\Mensajes\ClientMessageIdEnUso;
use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
use App\Models\Mensaje;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\LostConnectionDetector;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use PDOException;

/**
 * Envío de mensajes con garantías ACID (RF-06, RNF-06).
 *
 * En una sola transacción: se bloquea la conversación, se asigna seq = ultimo_seq + 1, se guarda
 * el mensaje y se actualizan el último mensaje y los no leídos. Se guarda completo o no se guarda nada.
 */
class MensajeService implements Mensajeria
{
    public const POR_PAGINA = 50;

    public const MAXIMO_RESULTADOS = 30;

    public function __construct(
        private readonly MensajeRepositorio $mensajes,
        private readonly BuscadorRepositorio $buscador,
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

    public function historial(User $usuario, int $conversacionId, ?int $antesDeSeq): array
    {
        $this->exigirParticipante($usuario, $conversacionId);

        // Se pide uno más para saber si quedan mensajes más atrás
        $mensajes = $this->mensajes->anteriores($conversacionId, $antesDeSeq, self::POR_PAGINA + 1);
        $hayMas = $mensajes->count() > self::POR_PAGINA;

        return [
            'mensajes' => $mensajes->slice($hayMas ? 1 : 0)->map(fn (Mensaje $m) => $m->paraCliente())->values()->all(),
            'hayMas' => $hayMas,
            'participantes' => $this->mensajes->participantesConCursores($conversacionId)
                ->map(fn (Participante $p) => [
                    'usuarioId' => $p->user_id,
                    'nombre' => $p->usuario->nombre,
                    'nombreUsuario' => $p->usuario->nombre_usuario,
                    'colorAvatar' => $p->usuario->color_avatar->value,
                    'fotoUrl' => $p->usuario->foto_url,
                    'entregadoHastaSeq' => $p->entregado_hasta_seq,
                    'leidoHastaSeq' => $p->leido_hasta_seq,
                ])->values()->all(),
        ];
    }

    public function buscar(User $usuario, string $texto): array
    {
        return $this->buscador->buscar($usuario->id, $texto, self::MAXIMO_RESULTADOS)
            ->map(fn (object $fila) => [
                'id' => (int) $fila->id,
                'conversacionId' => (int) $fila->conversacion_id,
                'conversacionNombre' => $fila->tipo === 'INDIVIDUAL' ? ($fila->otro_nombre ?? 'Chat') : $fila->grupo_nombre,
                'tipo' => $fila->tipo,
                'seq' => (int) $fila->seq,
                'emisorId' => (int) $fila->emisor_id,
                'emisorNombre' => $fila->emisor_nombre,
                // Las coincidencias van entre \u0002 y \u0003 (ver BuscadorRepositorioPostgres)
                'fragmento' => $fila->fragmento,
                'creadoEn' => Carbon::parse($fila->created_at, 'UTC')->toIso8601ZuluString('millisecond'),
            ])->values()->all();
    }

    private function exigirParticipante(User $usuario, int $conversacionId): void
    {
        if (! $this->mensajes->existeConversacion($conversacionId)) {
            throw new ConversacionNoEncontrada;
        }

        if (! $this->mensajes->esParticipanteActivo($conversacionId, $usuario->id)) {
            throw new NoEsParticipante;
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
