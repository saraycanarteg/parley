<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface DirectorioUsuarios
{
    public function buscar(string $texto, User $quienBusca): Collection;
}
