<?php

namespace App\Services\Google;

/** Lo que Google dice de quien acaba de aceptar el acceso. */
final readonly class CuentaGoogle
{
    public function __construct(
        /** Identificador estable de la cuenta en Google (el "sub"). Es lo que se vincula, no el correo. */
        public string $id,
        public string $email,
        public bool $emailVerificado,
        public string $nombre,
        public ?string $fotoUrl,
    ) {}
}
