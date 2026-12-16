<?php

namespace App\Contracts;

interface ConsultaPresencia
{
    public function estadoDe(array $usuarioIds): array;
}
