<?php

namespace App\Services;

use App\Contracts\DirectorioUsuarios;
use App\Contracts\UsuarioRepositorio;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UsuarioService implements DirectorioUsuarios
{
    private const MAXIMO_RESULTADOS = 20;

    public function __construct(private readonly UsuarioRepositorio $usuarios) {}

    public function buscar(string $texto, User $quienBusca): Collection
    {
        return $this->usuarios->buscar($texto, $quienBusca->id, self::MAXIMO_RESULTADOS);
    }
}
