<?php

namespace App\Repositories;

use App\Contracts\CuentaRepositorio;
use App\Enums\EstadoSesion;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CuentaRepositorioEloquent implements CuentaRepositorio
{
    public function listar(?string $texto, ?EstadoSesion $sesion, int $porPagina, int $pagina): LengthAwarePaginator
    {
        $tokenVigente = fn (Builder $t) => $t->whereNull('revocado_en')->where('expira_en', '>', now());

        return User::query()
            ->when($texto !== null && $texto !== '', function (Builder $q) use ($texto) {
                $patron = '%'.addcslashes(mb_strtolower($texto), '%_\\').'%';

                $q->where(fn (Builder $o) => $o
                    ->whereRaw('LOWER(nombre) LIKE ?', [$patron])
                    ->orWhereRaw('LOWER(nombre_usuario) LIKE ?', [$patron])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$patron]));
            })
            ->when($sesion === EstadoSesion::Activa, fn (Builder $q) => $q->whereHas('refreshTokens', $tokenVigente))
            ->when($sesion === EstadoSesion::Inactiva, fn (Builder $q) => $q->whereDoesntHave('refreshTokens', $tokenVigente))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate($porPagina, ['*'], 'pagina', $pagina);
    }

    public function buscarPorId(int $id): ?User
    {
        return User::find($id);
    }

    public function suspender(int $usuarioId): void
    {
        User::whereKey($usuarioId)->update(['suspendido_en' => now()]);
    }

    public function reactivar(int $usuarioId): void
    {
        User::whereKey($usuarioId)->update(['suspendido_en' => null]);
    }

    public function revocarTokens(int $usuarioId): int
    {
        return RefreshToken::where('user_id', $usuarioId)
            ->whereNull('revocado_en')
            ->update(['revocado_en' => now()]);
    }
}
