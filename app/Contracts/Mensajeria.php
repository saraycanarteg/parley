<?php

namespace App\Contracts;

use App\Models\User;

interface Mensajeria
{
    public function enviar(User $emisor, int $conversacionId, string $clientMessageId, string $contenido): array;

    public function historial(User $usuario, int $conversacionId, ?int $antesDeSeq): array;

    public function buscar(User $usuario, string $texto): array;
}
