<?php

namespace App\Contracts;

use App\Models\User;

interface Sincronizador
{
    public function pendientes(User $usuario, array $ultimoSeqPorConversacion): array;
}
