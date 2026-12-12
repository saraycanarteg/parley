<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface BuscadorRepositorio
{
    /**
     * Mensajes de las conversaciones donde el usuario sigue que contienen las palabras de
     * $texto (búsqueda de texto completo en español), del más reciente al más antiguo. Cada fila
     * trae un fragmento con las coincidencias entre los marcadores INICIO_RESALTADO y FIN_RESALTADO.
     *
     * @return Collection<int, object>
     */
    public function buscar(int $usuarioId, string $texto, int $limite): Collection;
}
