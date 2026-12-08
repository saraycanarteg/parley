<?php

/*
| Tokens de la API (RF-02, RNF-04). El secreto nunca se sube al repositorio.
*/

return [

    // Clave HS256 de 256 bits como mínimo (32 caracteres o más)
    'secret' => env('JWT_SECRET'),

    // Vida del token de acceso
    'minutos_acceso' => (int) env('JWT_MINUTOS_ACCESO', 15),

    // Vida del token de refresco
    'dias_refresco' => (int) env('JWT_DIAS_REFRESCO', 7),

];
