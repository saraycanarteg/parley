<?php

namespace App\Contracts;

use App\Models\Mensaje;
use Illuminate\Support\Collection;

interface PendientesRepositorio
{
    /**
     * Mensajes posteriores al último seq que el cliente tiene de cada conversación, solo de las
     * conversaciones donde el usuario sigue. Ordenados por conversación y seq.
     *
     * @param  array<int, int>  $ultimoSeqPorConversacion  conversacionId => último seq conocido
     * @return Collection<int, Mensaje>
     */
    public function despuesDe(int $usuarioId, array $ultimoSeqPorConversacion, int $limite): Collection;
}
