<?php

namespace App\Contracts;

use App\Models\RefreshToken;
use App\Models\User;
use Carbon\CarbonInterface;

interface RefreshTokenRepositorio
{
    /** Recibe el hash SHA-256: el token en claro nunca llega a la base. */
    public function guardar(User $usuario, string $hash, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): RefreshToken;

    /** El token con ese hash, esté o no vigente. */
    public function buscarPorHash(string $hash): ?RefreshToken;

    /**
     * Cambia un token por otro en una sola transacción: el actual queda revocado y apunta al nuevo.
     * Si dos pedidos llegan a la vez con el mismo token, solo uno lo consigue.
     *
     * @return RefreshToken|null El token nuevo, o null si el actual ya se usó, se revocó o venció.
     */
    public function rotar(string $hashActual, string $hashNuevo, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): ?RefreshToken;

    /** Revoca el token. Devuelve false si no existe o ya no estaba vigente. */
    public function revocar(string $hash): bool;
}
