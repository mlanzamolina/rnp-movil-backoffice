<?php

/*
|--------------------------------------------------------------------------
| Pases Wallet - Certificación de Nacimiento (RNP Móvil)
|--------------------------------------------------------------------------
|
| Configuración central para la generación de pases de Apple Wallet y
| Google Wallet. Todo el código de la funcionalidad debe leer estos
| valores vía config('wallet.*') y nunca env() directamente, para ser
| compatible con `php artisan config:cache`.
|
| Las llaves privadas, certificados .pem y el service-account.json de
| Google deben vivir FUERA de public/ y FUERA del repositorio, con
| permisos restringidos (chmod 600 en Linux).
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Apple Wallet (.pkpass)
    |--------------------------------------------------------------------------
    */
    'apple' => [
        'enabled' => (bool) env('WALLET_APPLE_ENABLED', false),

        // Identificadores emitidos por Apple Developer.
        // Fallback a las variables APPLE_* ya existentes en el .env.
        'pass_type_id' => env('WALLET_APPLE_PASS_TYPE_ID', env('APPLE_PASS_TYPE_ID', 'pass.hn.rnp.certificacion.nacimiento')),
        'team_id' => env('WALLET_APPLE_TEAM_ID', env('APPLE_TEAM_ID')),

        'organization' => env('WALLET_APPLE_ORGANIZATION_NAME', 'Registro Nacional de las Personas'),
        'description' => env('WALLET_APPLE_DESCRIPTION', 'Certificación de Nacimiento'),
        'logo_text' => env('WALLET_APPLE_LOGO_TEXT', 'RNP'),

        // Credenciales de firma. Dos alternativas (prioridad: p12):
        //  1) Bundle PKCS#12 (.p12) exportado de Apple Developer.
        //  2) Par PEM ya convertido (signerCert.pem + signerKey.pem).
        // La cadena WWDR (PEM) es obligatoria en ambos casos.
        'p12_path' => env('WALLET_APPLE_P12_PATH', env('APPLE_P12_PATH')),
        'p12_password' => env('WALLET_APPLE_P12_PASSWORD', env('APPLE_P12_PASSWORD')),
        'cert_path' => env('WALLET_APPLE_CERT_PATH'),
        'key_path' => env('WALLET_APPLE_KEY_PATH'),
        'key_password' => env('WALLET_APPLE_KEY_PASSWORD'),
        'wwdr_path' => env('WALLET_APPLE_WWDR_CERT_PATH', env('APPLE_WWDR_PATH')),

        // Imágenes del pase: icon.png, icon@2x.png, logo.png, logo@2x.png.
        // (?: y no default de env(): la variable puede existir vacía en .env)
        'assets_path' => env('WALLET_APPLE_ASSETS_PATH') ?: storage_path('app/wallet/apple/assets'),

        // base64: devuelve el .pkpass embebido en el JSON.
        // url:    guarda el .pkpass en passes_path y devuelve
        //         public_base_url/{serial}.pkpass servido con
        //         Content-Type application/vnd.apple.pkpass.
        'return_mode' => env('WALLET_APPLE_RETURN_MODE', 'base64'),
        'public_base_url' => env('WALLET_APPLE_PKPASS_PUBLIC_BASE_URL', env('APPLE_PKPASS_PUBLIC_BASE_URL')),

        // Colores institucionales del pase.
        'background_color' => env('WALLET_APPLE_BACKGROUND_COLOR', 'rgb(11,66,120)'),
        'foreground_color' => env('WALLET_APPLE_FOREGROUND_COLOR', 'rgb(255,255,255)'),
        'label_color' => env('WALLET_APPLE_LABEL_COLOR', 'rgb(255,255,255)'),

        // Carpeta de trabajo para armar el paquete y cache de .pkpass.
        'tmp_path' => storage_path('app/wallet/tmp'),
        'passes_path' => storage_path('app/wallet/passes'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Wallet (Save to Google Wallet - JWT RS256)
    |--------------------------------------------------------------------------
    | Reutiliza las variables GOOGLE_WALLET_* ya existentes en el .env.
    */
    'google' => [
        'enabled' => (bool) env('WALLET_GOOGLE_ENABLED', false),

        'issuer_id' => env('GOOGLE_WALLET_ISSUER_ID'),
        'class_id' => env('GOOGLE_WALLET_CLASS_ID'),
        'service_account_json' => env('GOOGLE_WALLET_SERVICE_ACCOUNT_JSON'),
        'origins' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('GOOGLE_WALLET_ORIGINS', ''))
        ))),
        'logo_url' => env('GOOGLE_WALLET_LOGO_URL'),

        'card_title' => env('WALLET_GOOGLE_CARD_TITLE', 'Certificación de Nacimiento'),
        'background_color' => env('WALLET_GOOGLE_BACKGROUND_COLOR', '#0B4278'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache de pases
    |--------------------------------------------------------------------------
    | La generación implica SOAP + firmas criptográficas; se cachea por
    | hash de DNI (nunca DNI plano) + GUID de la certificación.
    */
    'cache' => [
        'enabled' => (bool) env('WALLET_PASS_CACHE_ENABLED', true),
        'ttl_days' => (int) env('WALLET_PASS_TTL_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | URL de verificación (QR del pase)
    |--------------------------------------------------------------------------
    | Plantilla con el marcador {guid}. Debe apuntar SIEMPRE a un dominio
    | oficial; nunca construirse con valores recibidos del cliente.
    */
    'validation_url_template' => env(
        'WALLET_VALIDATION_URL_TEMPLATE',
        'https://qr.rnp.hn/validarcertificados.aspx?id={guid}'
    ),

    // El servicio SOAP (fuente oficial de la certificación) se configura en config/soap.php.
];
