<?php

namespace App\Repositories;

use App\Contracts\UsuarioRepositorio;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UsuarioRepositorioEloquent implements UsuarioRepositorio
{
    public function buscarPorId(int $id): ?User
    {
        return User::find($id);
    }

    public function buscarPorEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function buscarPorGoogleId(string $googleId): ?User
    {
        return User::where('google_id', $googleId)->first();
    }

    public function existeEmail(string $email): bool
    {
        return User::where('email', $email)->exists();
    }

    public function existeNombreUsuario(string $nombreUsuario): bool
    {
        return User::where('nombre_usuario', $nombreUsuario)->exists();
    }

    public function crear(array $datos): User
    {
        // refresh() trae los valores por defecto de la base (rol y color del avatar)
        return User::create($datos)->refresh();
    }

    public function actualizar(User $usuario, array $datos): User
    {
        $usuario->update($datos);

        return $usuario;
    }

    public function vincularGoogle(User $usuario, string $googleId, ?string $fotoUrl): User
    {
        $usuario->google_id = $googleId;
        $usuario->foto_url ??= $fotoUrl;
        $usuario->save();

        return $usuario;
    }

    public function buscar(string $texto, int $excluirId, int $limite): Collection
    {
        // % y _ se buscan como texto, no como comodines
        $patron = '%'.addcslashes($texto, '\\%_').'%';

        return User::query()
            // whereLike no distingue mayúsculas (ILIKE en PostgreSQL)
            ->where(fn (Builder $q) => $q->whereLike('nombre_usuario', $patron)->orWhereLike('email', $patron))
            ->whereKeyNot($excluirId)
            ->whereNull('suspendido_en')
            ->orderBy('nombre_usuario')
            ->limit($limite)
            ->get();
    }
}
