<?php

return [

    'secret' => env('JWT_SECRET'),

    'minutos_acceso' => (int) env('JWT_MINUTOS_ACCESO', 15),

    'dias_refresco' => (int) env('JWT_DIAS_REFRESCO', 7),

];
