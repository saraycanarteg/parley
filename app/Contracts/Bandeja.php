<?php

namespace App\Contracts;

use App\Models\User;

/** Lista de chats de la barra lateral (RF-08). */
interface Bandeja
{
    /** @return list<array<string, mixed>> */
    public function conversaciones(User $usuario): array;
}
