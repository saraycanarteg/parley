<?php

namespace App\Contracts;

use App\Models\User;

interface Bandeja
{
    public function conversaciones(User $usuario): array;
}
