<?php

namespace App\Contracts;

interface VerificadorSalud
{
    public function verificar(): array;
}
