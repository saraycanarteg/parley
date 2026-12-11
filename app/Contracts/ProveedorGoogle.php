<?php

namespace App\Contracts;

use App\Exceptions\Auth\CredencialesInvalidas;
use App\Services\Google\CuentaGoogle;

/** Habla con Google (OAuth 2.0, flujo de código de autorización). */
interface ProveedorGoogle
{
    /** Dirección de Google a la que se manda al usuario para que acepte. El estado vuelve en el callback. */
    public function urlDeAutorizacion(string $estado): string;

    /**
     * Cambia el código que devolvió Google por los datos de la cuenta.
     *
     * @throws CredencialesInvalidas Si el código no sirve o Google no responde.
     */
    public function cuentaConCodigo(string $codigo): CuentaGoogle;
}
