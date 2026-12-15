<?php

/*
|--------------------------------------------------------------------------
| RNP MÓVIL - Seguridad de la API (plan de remediación 2026-09)
|--------------------------------------------------------------------------
|
| Medida 1: límites y alertas. Medida 2A: sesión de dispositivo (JWT).
| Medida 2B: token por escaneo. Medida 4: minimización de campos en v2.
| Todo el código lee config('movil.*'); nunca env() en runtime.
|
*/

// Carpeta de secretos fuera del repositorio (misma convención que rnp-wallet-*).
$secretos = rtrim((string) env('MOVIL_SECRETS_DIR', '/home/opc/rnp-movil'), '/');
$teamId = trim((string) env('WALLET_APPLE_TEAM_ID', env('APPLE_TEAM_ID', '')));

return [

    'secrets_dir' => $secretos,

    // Modo por nivel: false = observación (solo registra), true = estricto (bloquea).
    'estricto' => [
        'A' => (bool) env('MOVIL_ESTRICTO_A', false),
        'B' => (bool) env('MOVIL_ESTRICTO_B', false),
        'C' => (bool) env('MOVIL_ESTRICTO_C', false),
    ],

    // Versión mínima de la app que incluye el flujo de sesión (426 si es menor).
    'version_minima' => env('MOVIL_VERSION_MINIMA', '0.0.0'),

    // app_name de las API keys que NO usan sesión de dispositivo (kioskos, web).
    'exentos_sesion' => array_filter(explode(',', (string) env('MOVIL_EXENTOS_SESION', ''))),

    // Peticiones por minuto: [por instalación, por IP]. 0 = sin ese límite.
    // Por IP va en 0: el servidor está detrás de un balanceador y ve la misma IP para todos,
    // así que sería un cupo compartido por todo el país. El límite real es por teléfono.
    'limites' => [
        'nivel-a' => [(int) env('MOVIL_LIMITE_A_INST', 10), (int) env('MOVIL_LIMITE_A_IP', 0)],
        'nivel-b' => [(int) env('MOVIL_LIMITE_B_INST', 5), (int) env('MOVIL_LIMITE_B_IP', 0)],
        'nivel-c' => [(int) env('MOVIL_LIMITE_C_INST', 60), (int) env('MOVIL_LIMITE_C_IP', 0)],
        'desafio' => (int) env('MOVIL_LIMITE_DESAFIO_IP', 0),
        'sesion' => [(int) env('MOVIL_LIMITE_SESION_INST', 5), (int) env('MOVIL_LIMITE_SESION_IP', 0)],
        'token' => [(int) env('MOVIL_LIMITE_TOKEN_MIN', 5), (int) env('MOVIL_LIMITE_TOKEN_HORA', 20)],
    ],

    'sesion' => [
        'desafio_ttl' => 60,                                     // segundos, un solo uso
        'duracion' => (int) env('MOVIL_SESION_SEGUNDOS', 1800),  // 30 min
    ],

    // Medida 2C: firma por petición con una llave del hardware del teléfono (Android Keystore / App Attest).
    // exigir = false: la firma se verifica y solo se registra; true: sin llave no hay sesión y sin firma
    // válida no hay respuesta (un token copiado a otra herramienta no sirve).
    'firma' => [
        'exigir' => (bool) env('MOVIL_FIRMA_EXIGIR', false),
        'ventana_segundos' => (int) env('MOVIL_FIRMA_VENTANA', 120),
    ],

    'jwt' => [
        'iss' => env('MOVIL_JWT_ISS', parse_url((string) env('APP_URL'), PHP_URL_HOST) ?: 'app.rnp.hn'),
        'aud' => 'api-movil',
        'kid' => env('MOVIL_JWT_KID', 'sesion-2026-09'),
        // PEM ES256 en MOVIL_SECRETS_DIR. Generar:
        //   openssl ecparam -name prime256v1 -genkey -noout -out sesion.key
        //   openssl ec -in sesion.key -pubout -out sesion.pub
        'privada' => env('MOVIL_JWT_PRIVADA', "$secretos/sesion.key"),
        'publica' => env('MOVIL_JWT_PUBLICA', "$secretos/sesion.pub"),
        // Rotación: publicar la nueva, seguir aceptando la anterior 1 hora y retirarla.
        'kid_anterior' => env('MOVIL_JWT_KID_ANTERIOR'),
        'publica_anterior' => env('MOVIL_JWT_PUBLICA_ANTERIOR'),
    ],

    'play_integrity' => [
        'package' => env('MOVIL_ANDROID_PACKAGE', 'info.rnphn.sin_rnp'),
        // Reutiliza la cuenta de servicio de Google Wallet si el proyecto de Cloud es el mismo
        // que está vinculado a Play Console (con la Play Integrity API habilitada).
        'cuenta_servicio' => trim((string) env('MOVIL_PLAY_INTEGRITY_JSON', env('GOOGLE_WALLET_SERVICE_ACCOUNT_JSON', "$secretos/play-integrity.json"))),
        'exigir_licencia' => (bool) env('MOVIL_PLAY_EXIGIR_LICENCIA', false),
        'ventana_segundos' => 300,
        // Verificaciones por día que Google permite al proyecto (10.000 por defecto). Subirlo
        // aquí cuando Google apruebe un aumento; solo afecta el seguimiento y las alertas.
        'cuota_diaria' => (int) env('MOVIL_PLAY_CUOTA_DIARIA', 10000),
    ],

    'app_attest' => [
        // App ID = TEAMID.bundleId; el Team ID sale de WALLET_APPLE_TEAM_ID / APPLE_TEAM_ID.
        'team_id' => env('MOVIL_APP_ATTEST_TEAM_ID', $teamId ?: null),
        'bundle_id' => env('MOVIL_IOS_BUNDLE_ID', 'rnphn.info.sinrnphn80'),
        'app_id' => env('MOVIL_APP_ATTEST_APP_ID', $teamId !== '' ? $teamId . '.' . env('MOVIL_IOS_BUNDLE_ID', 'rnphn.info.sinrnphn80') : null),
        // https://www.apple.com/certificateauthority/Apple_App_Attestation_Root_CA.pem
        'root_ca' => env('MOVIL_APP_ATTEST_ROOT_CA', "$secretos/Apple_App_Attestation_Root_CA.pem"),
        'aceptar_development' => (bool) env('MOVIL_APP_ATTEST_DEVELOPMENT', false), // solo apptest
    ],

    // Solo apptest. En producción el archivo app/Services/Movil/BypassPruebas.php se elimina.
    'bypass' => [
        'habilitado' => (bool) env('MOVIL_BYPASS_HABILITADO', false),
        'secreto' => env('MOVIL_BYPASS_SECRETO'),
        'instalaciones' => array_filter(explode(',', (string) env('MOVIL_BYPASS_INSTALACIONES', ''))),
    ],

    'token_consulta' => [
        'ttl' => 600,     // 10 min
        'max_usos' => 3,
    ],

    // Medida 4: minimización en v2. 'conservar' = claves de primer nivel permitidas
    // (vacío = todas); 'quitar' = claves eliminadas en los niveles anidados.
    // Pendiente la lista definitiva de campos por pantalla (Marco).
    'campos_v2' => [
        'certificado' => [
            'conservar' => array_filter(explode(',', (string) env('MOVIL_V2_CERTIFICADO_CONSERVAR', ''))),
            'quitar' => array_filter(explode(',', (string) env('MOVIL_V2_CERTIFICADO_QUITAR', ''))),
        ],
        'arbol' => [
            'conservar' => array_filter(explode(',', (string) env('MOVIL_V2_ARBOL_CONSERVAR', ''))),
            'quitar' => array_filter(explode(',', (string) env('MOVIL_V2_ARBOL_QUITAR', ''))),
        ],
    ],

    'alertas' => [
        'correo' => env('MOVIL_ALERTAS_CORREO'),
        'llave_invalida_hora' => 100,
        'dni_distintos_hora' => 30,
        'atestacion_fallida_hora' => 20,
        'sesion_requerida_hora' => 100,
        'ips_por_instalacion_hora' => 5,
        // Aviso cuando las verificaciones de Play Integrity del día pasan este porcentaje de la cuota.
        'cuota_play_porcentaje' => 80,
    ],
];
