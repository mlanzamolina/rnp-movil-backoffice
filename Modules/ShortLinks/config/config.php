<?php

return [
    'name' => 'ShortLinks',

    // Base de las URL cortas y de los QR dinámicos. Con un subdominio sin ruta
    // (https://links.rnp.hn) quedan como https://links.rnp.hn/{alias}; ese subdominio
    // debe apuntar a esta aplicación. Con ruta (p. ej. {APP_URL}/s) se usa /s/{alias}.
    'url' => env('SHORTLINKS_URL', 'https://links.rnp.hn'),

    // País/ciudad de cada visita con stevebauman/location (config/location.php). El driver
    // actual (ip-api) es un servicio externo: la IP del visitante sale del servidor.
    'geolocation' => env('SHORTLINKS_GEOLOCATION', true),
];
