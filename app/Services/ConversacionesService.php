<?php

namespace App\Services;

use App\Contracts\ConversacionRepositorio;
use App\Contracts\ConversacionService;
use App\Contracts\RegistroEventos;
use App\Contracts\UsuarioRepositorio;
use App\Events\ConversacionActualizada;
use App\Exceptions\Conversaciones\AccesoDenegado;
use App\Exceptions\Conversaciones\ChatConUnoMismo;
use App\Exceptions\Conversaciones\GrupoLleno;
use App\Exceptions\Conversaciones\NoEsGrupo;
use App\Exceptions\Conversaciones\NoEsMiembro;
use App\Exceptions\Conversaciones\ParticipantesInsuficientes;
use App\Exceptions\Conversaciones\RetirarseASiMismo;
use App\Exceptions\Conversaciones\UsuarioNoDisponible;
use App\Exceptions\TiempoReal\ConversacionNoEncontrada;
use App\Exceptions\TiempoReal\NoEsParticipante;
use App\Http\Requests\CrearGrupoRequest;
use App\Models\Conversacion;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

class ConversacionesService implements ConversacionService
{
    public function __construct(
        private readonly ConversacionRepositorio $conversaciones,
        private readonly RegistroEventos $bitacora,
        private readonly UsuarioRepositorio $usuarios,
        private readonly ConnectionInterface $db,
        private readonly Gate $gate,
    ) {}

    public function abrirIndividual(User $usuario, int $otroId): array
    {
        if ($otroId === $usuario->id) {
            throw new ChatConUnoMismo;
        }

        $otro = $this->usuarios->buscarPorId($otroId);

        if ($otro === null || $otro->estaSuspendido()) {
            throw new UsuarioNoDisponible;
        }

        $clave = Conversacion::claveIndividual($usuario->id, $otro->id);
        $existente = $this->conversaciones->buscarPorClave($clave);

        if ($existente !== null) {
            return ['conversacion' => $this->detalle($existente->id, $usuario), 'nueva' => false];
        }

        try {
            $creada = $this->db->transaction(fn () => $this->conversaciones->crearIndividual($usuario->id, $otro->id));
        } catch (UniqueConstraintViolationException) {
            $existente = $this->conversaciones->buscarPorClave($clave);

            return ['conversacion' => $this->detalle($existente->id, $usuario), 'nueva' => false];
        }

        $this->bitacora->info('conversacion.creada', "Abrió un chat con @{$otro->nombre_usuario}", $usuario->id, [
            'conversacionId' => $creada->id,
            'conUsuarioId' => $otro->id,
        ]);
        $this->avisar(new ConversacionActualizada($creada->id, ConversacionActualizada::CREADA, [$usuario->id, $otro->id]));

        return ['conversacion' => $this->detalle($creada->id, $usuario), 'nueva' => true];
    }

    public function crearGrupo(User $creador, string $nombre, array $participantes): array
    {
        $otros = array_values(array_diff(array_unique($participantes), [$creador->id]));

        if (count($otros) < 2) {
            throw new ParticipantesInsuficientes;
        }

        if (count($this->conversaciones->usuariosActivos($otros)) !== count($otros)) {
            throw new UsuarioNoDisponible;
        }

        $miembros = [$creador->id, ...$otros];

        $grupo = $this->db->transaction(function () use ($nombre, $creador, $miembros) {
            $grupo = $this->conversaciones->crearGrupo($nombre, $creador->id);
            $this->conversaciones->agregarParticipantes($grupo->id, $miembros);

            return $grupo;
        });

        $this->bitacora->info('grupo.creado', "Creó el grupo \"{$nombre}\"", $creador->id, [
            'conversacionId' => $grupo->id,
            'participantes' => $otros,
        ]);
        $this->avisar(new ConversacionActualizada($grupo->id, ConversacionActualizada::CREADA, $miembros, $otros));

        return $this->detalle($grupo->id, $creador);
    }

    public function ver(User $usuario, int $conversacionId): array
    {
        $this->exigir('ver', $usuario, $conversacionId);

        return $this->detalle($conversacionId, $usuario);
    }

    public function agregarParticipantes(User $creador, int $grupoId, array $usuarioIds): array
    {
        $this->exigirGrupo($creador, $grupoId, 'administrar');

        $nuevos = array_values(array_diff(array_unique($usuarioIds), [$creador->id]));

        if (count($this->conversaciones->usuariosActivos($nuevos)) !== count($nuevos)) {
            throw new UsuarioNoDisponible;
        }

        $entraron = $this->db->transaction(function () use ($grupoId, $nuevos) {
            $this->conversaciones->bloquear($grupoId);

            $activos = $this->conversaciones->participantesActivos($grupoId);
            $libres = max(0, CrearGrupoRequest::MAXIMO_MIEMBROS - count($activos));
            if (count(array_diff($nuevos, $activos)) > $libres) {
                throw new GrupoLleno($libres);
            }

            return $this->conversaciones->incorporar($grupoId, $nuevos);
        });

        if ($entraron !== []) {
            $this->bitacora->info('grupo.participantes_agregados', 'Agregó personas al grupo', $creador->id, [
                'conversacionId' => $grupoId,
                'usuarioIds' => $entraron,
            ]);
            $this->avisar(new ConversacionActualizada(
                $grupoId,
                ConversacionActualizada::PARTICIPANTES_AGREGADOS,
                $this->conversaciones->participantesActivos($grupoId),
                $entraron,
            ));
        }

        return $this->detalle($grupoId, $creador);
    }

    public function retirarParticipante(User $creador, int $grupoId, int $usuarioId): array
    {
        $this->exigirGrupo($creador, $grupoId, 'administrar');

        if ($usuarioId === $creador->id) {
            throw new RetirarseASiMismo;
        }

        $this->db->transaction(function () use ($grupoId, $usuarioId) {
            $this->conversaciones->bloquear($grupoId);

            if (! $this->conversaciones->marcarSalida($grupoId, $usuarioId)) {
                throw new NoEsMiembro;
            }
        });

        $this->bitacora->info('grupo.participante_retirado', 'Retiró a una persona del grupo', $creador->id, [
            'conversacionId' => $grupoId,
            'usuarioId' => $usuarioId,
        ]);

        $this->avisar(new ConversacionActualizada(
            $grupoId,
            ConversacionActualizada::PARTICIPANTE_RETIRADO,
            [...$this->conversaciones->participantesActivos($grupoId), $usuarioId],
            [$usuarioId],
        ));

        return $this->detalle($grupoId, $creador);
    }

    public function salir(User $usuario, int $grupoId): void
    {
        $this->exigirGrupo($usuario, $grupoId, 'ver');

        $nuevoCreador = $this->db->transaction(function () use ($usuario, $grupoId) {
            $grupo = $this->conversaciones->bloquear($grupoId);

            if (! $this->conversaciones->marcarSalida($grupoId, $usuario->id)) {
                throw new NoEsParticipante;
            }

            if ($grupo->creador_id !== $usuario->id) {
                return null;
            }

            $heredero = $this->conversaciones->participanteMasAntiguo($grupoId);

            if ($heredero !== null) {
                $this->conversaciones->cambiarCreador($grupoId, $heredero);
            }

            return $heredero;
        });

        $this->bitacora->info('grupo.salida', 'Salió del grupo', $usuario->id, array_filter([
            'conversacionId' => $grupoId,
            'nuevoCreadorId' => $nuevoCreador,
        ], fn ($valor) => $valor !== null));

        $this->avisar(new ConversacionActualizada(
            $grupoId,
            ConversacionActualizada::PARTICIPANTE_SALIO,
            [...$this->conversaciones->participantesActivos($grupoId), $usuario->id],
            [$usuario->id],
        ));
    }

    private function exigirGrupo(User $usuario, int $grupoId, string $permiso): Conversacion
    {
        $conversacion = $this->exigir('ver', $usuario, $grupoId);

        if (! $conversacion->esGrupo()) {
            throw new NoEsGrupo;
        }

        return $permiso === 'ver' ? $conversacion : $this->exigir($permiso, $usuario, $grupoId);
    }

    private function exigir(string $permiso, User $usuario, int $conversacionId): Conversacion
    {
        $conversacion = $this->conversaciones->buscar($conversacionId) ?? throw new ConversacionNoEncontrada;
        $decision = $this->gate->forUser($usuario)->inspect($permiso, $conversacion);

        if ($decision->denied()) {
            throw $permiso === 'ver' ? new NoEsParticipante : new AccesoDenegado((string) $decision->message());
        }

        return $conversacion;
    }

    private function detalle(int $conversacionId, User $usuario): array
    {
        $conversacion = $this->conversaciones->conParticipantes($conversacionId);

        $participantes = $conversacion->participantes->map(fn (Participante $p) => [
            'id' => $p->user_id,
            'nombre' => $p->usuario->nombre,
            'nombreUsuario' => $p->usuario->nombre_usuario,
            'colorAvatar' => $p->usuario->color_avatar->value,
            'fotoUrl' => $p->usuario->foto_url,
            'esCreador' => $p->user_id === $conversacion->creador_id,
            'unidoEn' => $this->iso($p->unido_en),
        ])->values();

        $otro = $conversacion->esGrupo() ? null : $participantes->firstWhere('id', '!==', $usuario->id);

        return [
            'id' => $conversacion->id,
            'tipo' => $conversacion->tipo->value,
            'nombre' => $conversacion->esGrupo() ? $conversacion->nombre : ($otro['nombre'] ?? 'Chat'),
            'creadorId' => $conversacion->creador_id,
            'otroUsuario' => $otro === null ? null : collect($otro)->only(['id', 'nombre', 'nombreUsuario', 'colorAvatar', 'fotoUrl'])->all(),
            'participantes' => $participantes->all(),
            'ultimoSeq' => $conversacion->ultimo_seq,
            'creadaEn' => $this->iso($conversacion->created_at),
        ];
    }

    private function avisar(ConversacionActualizada $evento): void
    {
        try {
            event($evento->dontBroadcastToCurrentUser());
        } catch (BroadcastException $e) {
            report($e);
        }
    }

    private function iso(?Carbon $momento): ?string
    {
        return $momento?->clone()->utc()->toIso8601ZuluString('millisecond');
    }
}
