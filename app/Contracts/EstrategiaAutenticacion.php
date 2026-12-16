<?php

namespace App\Contracts;

use App\Models\User;

interface EstrategiaAutenticacion
{
    public function metodo(): string;

    public function identificador(array $credenciales): ?string;

    public function autenticar(array $credenciales): User;
}
