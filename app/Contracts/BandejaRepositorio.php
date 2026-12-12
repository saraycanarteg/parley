<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface BandejaRepositorio
{
    /**
     * Conversaciones donde el usuario sigue, con su último mensaje, sus no leídos y, en los chats
     * individuales, los datos de la otra persona. Una sola consulta (sin N+1), de la más reciente
     * a la más antigua.
     *
     * @return Collection<int, object>
     */
    public function conversacionesDe(int $usuarioId): Collection;
}
