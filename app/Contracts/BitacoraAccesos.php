<?php

namespace App\Contracts;

use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Deja en la bitácora (eventos_sistema, RF-09) y en el log lo que pasa al iniciar sesión.
 * Tipos: login.exitoso, login.fallido y login.bloqueado.
 */
interface BitacoraAccesos
{
    /** @param  string  $metodo  "correo" o "google" */
    public function loginExitoso(User $usuario, string $metodo, ?string $ip): void;

    /**
     * @param  string|null  $identificador  El correo que se intentó, si hay uno.
     * @param  string  $motivo  "credenciales" o "cuenta_suspendida"
     */
    public function loginFallido(?string $identificador, string $motivo, ?string $ip, ?User $usuario = null): void;

    public function loginBloqueado(string $identificador, CarbonInterface $hasta, ?string $ip): void;
}
