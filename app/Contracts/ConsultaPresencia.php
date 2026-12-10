<?php

namespace App\Contracts;

interface ConsultaPresencia
{
    /**
     * Si cada usuario está en línea y cuándo se conectó por última vez.
     *
     * @param  list<int>  $usuarioIds
     * @return list<array{usuarioId: int, enLinea: bool, ultimaConexion: ?string}>
     */
    public function estadoDe(array $usuarioIds): array;
}
