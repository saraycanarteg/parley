<?php

namespace App\Contracts;

use App\Models\User;

interface Sincronizador
{
    /**
     * Lo que el cliente se perdió mientras estuvo desconectado.
     *
     * @param  array<int, int>  $ultimoSeqPorConversacion  conversacionId => último seq que tiene
     * @return array{mensajes: list<array<string, mixed>>, hayMas: bool}
     */
    public function pendientes(User $usuario, array $ultimoSeqPorConversacion): array;
}
