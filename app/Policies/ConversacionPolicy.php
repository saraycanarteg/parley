<?php

namespace App\Policies;

use App\Contracts\ConversacionRepositorio;
use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Quién puede hacer qué en una conversación (patrón Policy, RF-04).
 *
 * Es la regla única de acceso: la usan la API de conversaciones y la autorización de los canales
 * conversacion.{id} de Reverb. Laravel la encuentra sola por el nombre (Conversacion -> ConversacionPolicy).
 */
class ConversacionPolicy
{
    public function __construct(private readonly ConversacionRepositorio $conversaciones) {}

    /** Ver la conversación, sus mensajes y escuchar su canal: solo quien sigue en ella. */
    public function ver(User $usuario, Conversacion $conversacion): Response
    {
        return $this->conversaciones->esParticipanteActivo($conversacion->id, $usuario->id)
            ? Response::allow()
            : Response::deny('No participas en esta conversación.');
    }

    /** Agregar o retirar personas: solo el creador del grupo, mientras siga en él. */
    public function administrar(User $usuario, Conversacion $conversacion): Response
    {
        if (! $conversacion->esGrupo()) {
            return Response::deny('Solo los grupos tienen participantes que administrar.');
        }

        return $conversacion->creador_id === $usuario->id && $this->conversaciones->esParticipanteActivo($conversacion->id, $usuario->id)
            ? Response::allow()
            : Response::deny('Solo quien creó el grupo puede agregar o retirar personas.');
    }
}
