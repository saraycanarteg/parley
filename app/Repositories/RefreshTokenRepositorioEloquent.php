<?php

namespace App\Repositories;

use App\Contracts\RefreshTokenRepositorio;
use App\Models\RefreshToken;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RefreshTokenRepositorioEloquent implements RefreshTokenRepositorio
{
    public function guardar(User $usuario, string $hash, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): RefreshToken
    {
        return RefreshToken::create($this->datos($usuario->id, $hash, $expiraEn, $ip, $userAgent));
    }

    public function buscarPorHash(string $hash): ?RefreshToken
    {
        return RefreshToken::where('token_hash', $hash)->first();
    }

    public function rotar(string $hashActual, string $hashNuevo, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): ?RefreshToken
    {
        return DB::transaction(function () use ($hashActual, $hashNuevo, $expiraEn, $ip, $userAgent) {
            // El bloqueo de la fila hace esperar al segundo pedido, que después ya la encuentra revocada
            $actual = RefreshToken::where('token_hash', $hashActual)->lockForUpdate()->first();

            if ($actual === null || ! $actual->estaVigente()) {
                return null;
            }

            $nuevo = RefreshToken::create($this->datos($actual->user_id, $hashNuevo, $expiraEn, $ip, $userAgent));
            $actual->update(['revocado_en' => now(), 'reemplazado_por_id' => $nuevo->id]);

            return $nuevo;
        });
    }

    public function revocar(string $hash): bool
    {
        return RefreshToken::where('token_hash', $hash)
            ->whereNull('revocado_en')
            ->update(['revocado_en' => now()]) > 0;
    }

    /** @return array<string, mixed> */
    private function datos(int $usuarioId, string $hash, CarbonInterface $expiraEn, ?string $ip, ?string $userAgent): array
    {
        return [
            'user_id' => $usuarioId,
            'token_hash' => $hash,
            'expira_en' => $expiraEn,
            'ip' => $ip,
            // La columna admite 255 caracteres
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
        ];
    }
}
