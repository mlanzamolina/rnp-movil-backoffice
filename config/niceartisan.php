<?php

// Nice Artisan v2 (vendor/bestmomo/nice-artisan/routes/web.php) agrega este middleware al grupo 'web'.
// Sin este archivo la consola /niceartisan queda abierta sin autenticación y ejecuta cualquier comando.
return [
    'middleware' => ['auth', '2fa', 'role:Admin'],
];
