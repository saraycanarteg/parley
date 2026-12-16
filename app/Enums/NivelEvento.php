<?php

namespace App\Enums;

enum NivelEvento: string
{
    case Info = 'INFO';
    case Advertencia = 'ADVERTENCIA';
    case Error = 'ERROR';
}
