<?php

/*
|--------------------------------------------------------------------------
| Web services SOAP del RNP (App\Services\Soap\RnpSoapClient)
|--------------------------------------------------------------------------
|
| Único punto de configuración de los .asmx institucionales. Cada servicio
| define su URL, la versión de envelope que acepta (la que ya funciona en
| producción), el namespace del WSDL y si lleva credenciales institucionales.
| Todo el código lee config('soap.*'); nunca env() en runtime.
|
*/

return [

    // Se anexan al final de cada solicitud, como en los controladores históricos.
    'credenciales' => [
        'CodigoInstitucion' => env('CodigoInstitucion'),
        'CodigoSeguridad' => env('CodigoSeguridad'),
        'UsuarioInstitucion' => env('UsuarioInstitucion'),
    ],

    // Segundos por llamada (antes era ilimitado). Cada servicio puede sobreescribirlo.
    'timeout' => (int) env('SOAP_TIMEOUT', 60),

    // false conserva el comportamiento histórico; activar cuando la cadena TLS esté confiable.
    'verificar_ssl' => (bool) env('SOAP_VERIFICAR_SSL', false),

    'servicios' => [
        // WSAppsRNP: inscripciones, certificados, árbol genealógico, catálogos, expedientes.
        'principal' => ['url' => env('wsRNP_I'), 'version' => '1.2'],

        // Catálogo de barrios (otro .asmx).
        'barrios' => ['url' => env('wsRNP_B'), 'version' => '1.1'],

        // WSkioskos.
        'kiosko' => ['url' => env('wsRNP_Kiosko'), 'version' => '1.1'],

        // Verificación biométrica (MBSS): otro namespace y sin credenciales institucionales.
        'huella' => [
            'url' => env('wsRNPHuella'),
            'version' => '1.1',
            'namespace' => 'http://honduras.rnp.gob/',
            'credenciales' => false,
            'timeout' => 120,
            'transaction_number' => env('transaction_number'),
            'transaction_client' => env('transaction_client'),
        ],
    ],
];
