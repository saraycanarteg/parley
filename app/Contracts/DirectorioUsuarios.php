<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface DirectorioUsuarios
{
    /**
     * Cuentas activas cuyo nombre de usuario o correo contiene el texto, sin quien busca.
     *
     * @return Collection<int, User>
     */
    public function buscar(string $texto, User $quienBusca): Collection;
}
