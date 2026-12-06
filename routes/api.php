<?php

/*
| Rutas de la API (prefijo /api). Cada módulo tiene su archivo en routes/api/
| y solo su dueño lo edita. Aquí no se escriben rutas, solo un require por módulo.
*/

require __DIR__.'/api/sistema.php';        // Saray
require __DIR__.'/api/mensajes.php';       // Saray
require __DIR__.'/api/auth.php';           // Dome
require __DIR__.'/api/conversaciones.php'; // Danny
require __DIR__.'/api/admin.php';          // Danny
require __DIR__.'/api/tiempo-real.php';    // Jeancarlo
