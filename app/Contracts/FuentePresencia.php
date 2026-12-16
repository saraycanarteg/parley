<?php

namespace App\Contracts;

interface FuentePresencia
{
    public const CANAL = 'presence-en-linea';

    public function usuariosConectados(): array;
}
