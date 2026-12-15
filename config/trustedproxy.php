<?php

/*
|--------------------------------------------------------------------------
| Proxies de confianza
|--------------------------------------------------------------------------
| Producción está detrás de un balanceador: sin esto, todas las peticiones llegan con la IP
| del balanceador y los límites por IP (config/movil.php) los comparte todo el país.
|
| TRUSTED_PROXIES = IP o rangos CIDR del balanceador, separados por coma. Solo de esas
| direcciones se acepta X-Forwarded-For; de cualquier otra se ignora, para que un cliente
| no pueda inventarse la IP y saltarse el límite. Nunca usar "*".
|
| Lo lee Illuminate\Http\Middleware\TrustProxies; los encabezados aceptados se fijan en
| bootstrap/app.php.
*/

return [
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))) ?: null,
];
