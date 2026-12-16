<?php

namespace App\Policies;

use App\Contracts\ConversacionRepositorio;
use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConversacionPolicy
{
    public function __construct(private readonly ConversacionRepositorio $conversaciones) {}

    public function ver(User $usuario, Conversacion $conversacion): Response
    {
        return $this->conversaciones->esParticipanteActivo($conversacion->id, $usuario->id)
            ? Response::allow()
            : Response::deny('No participas en esta conversación.');
    }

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
