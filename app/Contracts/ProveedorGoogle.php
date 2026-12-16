<?php

namespace App\Contracts;

use App\Services\Google\CuentaGoogle;

interface ProveedorGoogle
{
    public function urlDeAutorizacion(string $estado): string;

    public function cuentaConCodigo(string $codigo): CuentaGoogle;
}
