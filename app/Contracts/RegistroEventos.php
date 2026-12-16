<?php

namespace App\Contracts;

use App\Enums\NivelEvento;

interface RegistroEventos
{
    public function registrar(NivelEvento $nivel, string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;

    public function info(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;

    public function advertencia(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;

    public function error(string $tipo, string $descripcion, ?int $usuarioId = null, array $datos = []): void;
}
