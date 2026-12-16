<?php

namespace App\Services\Google;

final readonly class CuentaGoogle
{
    public function __construct(
        public string $id,
        public string $email,
        public bool $emailVerificado,
        public string $nombre,
        public ?string $fotoUrl,
    ) {}
}
