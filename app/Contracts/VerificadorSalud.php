<?php

namespace App\Contracts;

/**
 * Revisa que las dependencias de la app (por ahora, la base de datos) respondan.
 */
interface VerificadorSalud
{
    /**
     * @return array{estado: string, baseDeDatos: string}
     */
    public function verificar(): array;
}
