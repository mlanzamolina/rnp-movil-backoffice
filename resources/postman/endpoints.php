<?php

/*
|--------------------------------------------------------------------------
| Metadatos de la colección Postman (php artisan api:postman)
|--------------------------------------------------------------------------
|
| Cada ruta v2 registrada debe tener aquí su entrada y cada entrada su ruta;
| RutasApiTest lo verifica. La clave es el nombre de ruta sin el prefijo
| "v2." (una ruta con dos verbos se distingue como "nombre@POST"). Campos:
|   carpeta      clave de 'carpetas' (define el orden de la colección)
|   descripcion  markdown que ve quien prueba en Postman
|   ruta         valores de ejemplo para los parámetros {x} de la URL
|   query        [clave => [valor, ayuda]]; valor '' = se agrega deshabilitado
|   cuerpo       JSON de ejemplo (array PHP)
|   encabezados  encabezados adicionales
|   pruebas      script de Postman que corre tras la respuesta
|
*/

$paginacion = "Paginación: `MaxCount` cantidad por página, `SkipCount` página (desde 1), `Sorting` orden (`asc`/`desc` o vacío). Un código vacío devuelve la lista completa.";
$fotoBase64 = "`imgFoto` es la foto en JPEG codificada en Base64, sin el prefijo `data:image/...;base64,`.";

return [

    'descripcion' => <<<'MD'
API de RNP MÓVIL (Registro Nacional de las Personas, Honduras). `{{BASE_URL}}` apunta a `/api/v2`; las mismas rutas responden en `/api` (v1, obsoleta) para las instalaciones que aún no actualizan la app: solo cambia el prefijo.

**Encabezados en toda petición**
- `X-API-KEY`: llave creada en el panel (Ajustes > Apikey) con versión v2 y las rutas marcadas por nombre. Va como autenticación de la colección.
- `X-Instalacion-Id`: identificador de la instalación (UUID). Sirve para el límite por instalación y debe coincidir con el de la sesión.
- `Authorization: Bearer {{TOKEN_SESION}}`: sesión de dispositivo emitida por `dispositivo/sesion`. Mientras el nivel esté en modo observación puede ir vacío; en modo estricto es obligatorio.

**Flujo recomendado**: carpeta 00 en orden (desafío → sesión → token) y después cualquier otra petición. Los scripts guardan solos `DESAFIO`, `TOKEN_SESION` y los `TOKEN_*` de consulta en las variables de la colección.

**Respuesta de éxito** (igual en v1 y v2): `{ "message": { "success": ["Título"] }, "data": [ ... ] }`. Tickets, push, RCM, atención ciudadana y wallet conservan su propio envelope; se indica en cada petición.

**Errores en v2**: siempre `{ "codigo": "...", "mensaje": "..." }`.

| HTTP | codigo |
|---|---|
| 400 | `SOLICITUD_INVALIDA`, `DESAFIO_INVALIDO`, `VALOR_NO_VALIDO` |
| 401 | `NO_AUTORIZADO` (llave), `SESION_REQUERIDA`, `SESION_EXPIRADA`, `SESION_INVALIDA`, `TOKEN_EXPIRADO`, `TOKEN_INVALIDO` |
| 403 | `PERMISO_DENEGADO` (ruta o versión no habilitada en la llave), `ATESTACION_FALLIDA`, `PROPOSITO_INCORRECTO` |
| 404 | `NO_ENCONTRADO`, `IDENTIDAD_NO_ENCONTRADA`, `SIN_CERTIFICADO` |
| 409 | `YA_EXISTE` |
| 426 | `ACTUALIZAR_APP` |
| 429 | `LIMITE_EXCEDIDO` (+ `Retry-After`) |
| 502 | `SERVICIO_NO_DISPONIBLE` (web service del RNP), `CORREO_NO_ENVIADO` |

Los parámetros `{dni}` de v2 deben tener 13 dígitos; de lo contrario 404 `NO_ENCONTRADO`.
MD,

    'variables' => [
        'BASE_URL' => ['http://127.0.0.1:8081/RNP/RNP_AppBackOffice/api/v2', 'Raíz de la API. Local: 127.0.0.1:8081; apptest: https://apptest.rnp.hn/api/v2. Para la v1 (obsoleta) quite el /v2.'],
        'X-API-KEY' => ['', 'Llave de Ajustes > Apikey con versión v2 y las rutas marcadas.'],
        'INSTALACION_ID' => ['11111111-1111-1111-1111-111111111111', 'UUID de la instalación. En apptest debe estar en la lista del bypass.'],
        'APP_VERSION' => ['20.0.44', 'Versión de la app; menor a la mínima configurada responde 426 ACTUALIZAR_APP.'],
        'BYPASS_SECRETO' => ['', 'Solo apptest: secreto X-Dev-Bypass de Ajustes > Seguridad API Móvil para crear sesión sin atestación.'],
        'DESAFIO' => ['', 'Lo llena dispositivo/desafio.'],
        'TOKEN_SESION' => ['', 'Lo llena dispositivo/sesion (JWT de 30 minutos).'],
        'VALOR_ESCANEADO' => ['http://www.rnp.hn/valida/000568555', 'Contenido del QR o del código de barras del DNI.'],
        'TOKEN_CERTIFICADO' => ['', 'Lo llena token (propósito certificado).'],
        'TOKEN_ARBOL' => ['', 'Lo llena token (propósito arbol).'],
        'TOKEN_WALLET' => ['', 'Lo llena token (propósito wallet).'],
        'DNI_PRUEBA' => ['0501199503745', 'Número de identidad de 13 dígitos para las consultas por DNI.'],
        'GUID_CERTIFICADO' => ['000e2680-b000-11ee-a241-55a52b30d7cc', 'GUID del QR impreso en un certificado de nacimiento.'],
        'CODIGO_QR_DNI' => ['004636519', 'Código del QR de validación del DNI (lo que sigue a http://www.rnp.hn/valida/).'],
        'NOTICIA_ID' => ['1', 'Id de una noticia publicada.'],
        'PKPASS_ARCHIVO' => ['certificado.pkpass', 'Nombre del .pkpass devuelto por obtenerPaseWalletNacimiento cuando WALLET_APPLE_RETURN_MODE=url.'],
        'FOTO_BASE64' => ['', 'Foto JPEG en Base64 sin prefijo data:, para comparar foto y para el adjunto de tickets.'],
        'HUELLA_WSQ_BASE64' => ['', 'Huella en formato WSQ codificada en Base64.'],
    ],

    'carpetas' => [
        'sesion' => ['00 Sesión y token (solo v2)', 'Seguridad de la app: sesión de dispositivo atestada (Play Integrity / App Attest) y tokens de consulta por escaneo, para que el DNI nunca viaje en la URL. Correr en orden: desafío, sesión, token.'],
        'inscripciones' => ['01 Inscripciones por DNI', 'Consultas de la inscripción de una persona en el web service del RNP. Nivel A: datos personales.'],
        'certificados' => ['02 Certificados', 'Validación del QR impreso en un certificado de nacimiento.'],
        'catalogos' => ['03 Catálogos', 'Catálogos geográficos y de referencia del RNP. Todos son POST con los mismos campos: un código vacío devuelve la lista completa.'],
        'arbol' => ['04 Revisión del árbol genealógico', 'Flujo de indexación: el ciudadano revisa su árbol y aprueba o rechaza la corrección.'],
        'expedientes' => ['05 Expedientes CODEX', 'Estado de un expediente del sistema CODEX.'],
        'registros' => ['06 Pre-registro NNA y traslados', 'Solicitudes que la app guarda en la base institucional: pre-registro de niñas, niños y adolescentes para enrolamiento, y traslados del lugar de entrega del DNI.'],
        'rcm' => ['07 Parámetros y RCM', 'Parámetros publicados a la app y mapa de Registros Civiles Municipales, ventanillas y kioskos.'],
        'noticias' => ['08 Noticias', 'Noticias institucionales que muestra la app.'],
        'tickets' => ['09 Tickets', 'Tickets de soporte. Módulo heredado: responde `{status, message, data}` y sus errores de negocio van con HTTP 200 y `status: 0`.'],
        'push' => ['10 Notificaciones push', 'Registro de tokens Expo y envío de una noticia a todas las instalaciones activas. Envelope propio `{ok, ...}`.'],
        'correo' => ['11 Correo', 'Envío de correo desde la app con la cuenta institucional o la de Atención al Ciudadano.'],
        'atencion' => ['12 Atención al ciudadano', 'Reportes de atención enviados desde la app.'],
        'kiosko' => ['13 Kiosko', 'Servicios de los kioskos de autoservicio (web service WSkioskos). La llave de los kioskos debe estar en "API keys exentas de sesión".'],
        'wallet' => ['14 Wallet', 'Pases de Apple Wallet y Google Wallet con la certificación de nacimiento.'],
    ],

    'endpoints' => [

        // 00 Sesión y token ------------------------------------------------------
        'dispositivo.desafio' => [
            'carpeta' => 'sesion',
            'descripcion' => "Primer paso de la sesión de dispositivo. Devuelve un desafío de un solo uso que vence en 60 segundos y debe firmarse en la atestación.\n\nRespuesta: `{ \"desafio\": \"...\", \"expiraEn\": 60 }`. El script guarda `DESAFIO` para la siguiente petición.",
            'pruebas' => "const j = pm.response.json();\npm.collectionVariables.set('DESAFIO', j.desafio || '');\npm.test('desafío recibido', () => pm.expect(j.desafio).to.be.a('string'));",
        ],
        'dispositivo.sesion' => [
            'carpeta' => 'sesion',
            'descripcion' => "Crea la sesión de dispositivo y devuelve el JWT que va en `Authorization: Bearer` en el resto de peticiones.\n\n- `plataforma`: `android` o `ios`.\n- `desafio`: el de `dispositivo/desafio` (un solo uso).\n- `appVersion`: menor a la versión mínima configurada responde 426 `ACTUALIZAR_APP`.\n- `instalacionId`: UUID estable de la instalación; debe coincidir con `X-Instalacion-Id`.\n- `atestacion`: Android `{ \"integrityToken\": \"...\", \"llavePublica\": \"...\" }` con `requestHash` = SHA-256 de `desafio.llavePublica` (la llave del Keystore con la que la app firma cada petición; sin ella, SHA-256 del desafío); iOS `{ \"keyId\", \"attestation\" }` la primera vez y `{ \"keyId\", \"assertion\" }` después.\n\nEn **apptest** se puede omitir la atestación enviando el encabezado `X-Dev-Bypass` con el secreto del panel y una `instalacionId` autorizada. Sin atestación válida ni bypass: 403 `ATESTACION_FALLIDA`.\n\nRespuesta: `{ \"tokenSesion\": \"...\", \"expiraEn\": 1800, \"firma\": true, \"horaServidor\": 1765742400 }`. Con `firma: true` cada petición debe llevar `X-Firma` y `X-Firma-Tiempo`, firmados con la llave del teléfono: ese token no sirve desde Postman (401 `FIRMA_REQUERIDA`). Las sesiones creadas con `X-Dev-Bypass` no llevan firma. El script guarda `TOKEN_SESION`.",
            'encabezados' => ['X-Dev-Bypass' => '{{BYPASS_SECRETO}}'],
            'cuerpo' => [
                'plataforma' => 'android',
                'desafio' => '{{DESAFIO}}',
                'appVersion' => '{{APP_VERSION}}',
                'instalacionId' => '{{INSTALACION_ID}}',
                'atestacion' => ['integrityToken' => ''],
            ],
            'pruebas' => "const j = pm.response.json();\nif (j.tokenSesion) pm.collectionVariables.set('TOKEN_SESION', j.tokenSesion);\npm.test('sesión emitida', () => pm.expect(j.tokenSesion).to.be.a('string'));",
        ],
        'token' => [
            'carpeta' => 'sesion',
            'descripcion' => "Resuelve en el servidor el DNI a partir del QR o del código de barras escaneado y emite un token opaco por propósito (`certificado`, `arbol`, `wallet`). Cada token dura 10 minutos y admite 3 usos; así el DNI nunca viaja en la URL.\n\n- `valorEscaneado`: contenido del QR (`http://www.rnp.hn/valida/...`) o del código de barras.\n- `tipo`: `qr` o `barras`.\n- `propositos`: lista con uno o más propósitos.\n\nRespuesta: `{ \"tokens\": { \"certificado\": \"...\", \"arbol\": \"...\" }, \"expiraEn\": 600 }`. 404 `IDENTIDAD_NO_ENCONTRADA` si el código no corresponde a una identidad. El script guarda `TOKEN_CERTIFICADO`, `TOKEN_ARBOL` y `TOKEN_WALLET`.",
            'cuerpo' => ['valorEscaneado' => '{{VALOR_ESCANEADO}}', 'tipo' => 'qr', 'propositos' => ['certificado', 'arbol', 'wallet']],
            'pruebas' => "const j = pm.response.json();\nconst t = j.tokens || {};\n['certificado', 'arbol', 'wallet'].forEach(p => { if (t[p]) pm.collectionVariables.set('TOKEN_' + p.toUpperCase(), t[p]); });\npm.test('tokens emitidos', () => pm.expect(j.tokens).to.be.an('object'));",
        ],
        'certificadoNacimiento' => [
            'carpeta' => 'sesion',
            'descripcion' => "Certificación de nacimiento de la persona escaneada, sin DNI en la URL: el servidor lo toma del `X-Token-Consulta` (propósito `certificado`).\n\nMisma respuesta que `obtenerCertificadoNacimiento/{dni}`, con los campos que permita la minimización configurada en Ajustes > Seguridad API Móvil. Errores: 401 `TOKEN_EXPIRADO` / `TOKEN_INVALIDO`, 403 `PROPOSITO_INCORRECTO`.",
            'encabezados' => ['X-Token-Consulta' => '{{TOKEN_CERTIFICADO}}'],
        ],
        'arbolGenNuclear' => [
            'carpeta' => 'sesion',
            'descripcion' => "Árbol genealógico nuclear de la persona escaneada, con `X-Token-Consulta` de propósito `arbol`. Misma respuesta que `obtenerArbolGenNuclear/{dni}`, con la minimización configurada (por ejemplo, sin el DNI de los familiares).",
            'encabezados' => ['X-Token-Consulta' => '{{TOKEN_ARBOL}}'],
        ],
        'paseWallet' => [
            'carpeta' => 'sesion',
            'descripcion' => "Pases Wallet (Apple y Google) de la persona escaneada, con `X-Token-Consulta` de propósito `wallet`. Misma respuesta que `obtenerPaseWalletNacimiento/{dni}`.",
            'encabezados' => ['X-Token-Consulta' => '{{TOKEN_WALLET}}'],
        ],

        // 01 Inscripciones -------------------------------------------------------
        'obtenerInscripcionNacimiento' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Datos de la inscripción de nacimiento de un DNI (nombres, apellidos, fecha y lugar de nacimiento, padres, estado del DNI).\n\nRespuesta: `data[0].InscripcionNacimiento` con los campos del RNP, más `Edad` (años cumplidos), `EdadMeses` y `FechaServidor` (`d-m-Y`) calculados en el servidor.",
        ],
        'obtenerCertificadoNacimiento' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Certificación de nacimiento en PDF. `data[0].Certificado` trae el PDF en Base64 y `GUID` el identificador del QR impreso, con el que después se valida en `obtenerValidarCertificado/{guid}`.",
        ],
        'obtenerInfoCompletaInscripcion' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Información completa de la inscripción: nacimiento, estado civil, defunción si existe y datos del DNI vigente. Respuesta en `data[0].InfoCompletaInscripcion` más `FechaServidor`.",
        ],
        'obtenerArbolGenealogico' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Árbol genealógico completo de la persona: padres, abuelos e hijos registrados en el RNP.",
        ],
        'obtenerArbolGenNuclear' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Núcleo familiar de la persona (padres, cónyuge e hijos). Es la consulta que usa la pantalla de árbol de la app.",
        ],
        'obtenerArbolGenealogico@POST' => [
            'carpeta' => 'inscripciones',
            'titulo' => 'obtenerArbolGenealogico (POST)',
            'descripcion' => "Variante histórica con el DNI en el cuerpo. Devuelve el **árbol nuclear** (igual que `obtenerArbolGenNuclear/{dni}`). Se conserva porque la app la usa; prefiera la versión GET.",
            'cuerpo' => ['dni' => '{{DNI_PRUEBA}}'],
        ],
        'obtenerDNIParaTraslado' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Datos del DNI vigente necesarios para solicitar un traslado: departamento, municipio y centro de entrega actuales, y número de secuencia.",
        ],
        'obtenerIdentidadxCodigoBarras' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Resuelve la identidad a partir del enlace del código de barras o del QR del DNI (`LinkCB`). Respuesta en `data[0].IdentidadxCodigoBarras` (DNI, nombres, fecha de nacimiento, vigencia) más `FechaServidor`.\n\nEs el endpoint que reemplaza `token` en las instalaciones sin sesión; usa el límite del nivel B.",
            'cuerpo' => ['LinkCB' => '{{VALOR_ESCANEADO}}'],
        ],
        'obtenerComparaFotoInscrito' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Comparación biométrica facial de una foto contra la registrada en el RNP. $fotoBase64\n\nRespuesta en `data[0].ComparaFotoInscrito` con el resultado y el porcentaje de coincidencia que devuelve el servicio.",
            'cuerpo' => ['NumeroIdentidad' => '{{DNI_PRUEBA}}', 'imgFoto' => '{{FOTO_BASE64}}'],
        ],
        'validarhuella' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Verificación de huellas contra el sistema biométrico (MBSS). `dni` es obligatorio; `finger_01` … `finger_10` llevan cada huella en WSQ Base64 y pueden ir vacías las que no se capturen.\n\nRespuesta: `{ \"message\": \"Huella validada con éxito.\" }` o `{ \"message\": \"Huella no validada.\" }`.",
            'cuerpo' => ['dni' => '{{DNI_PRUEBA}}', 'finger_01' => '{{HUELLA_WSQ_BASE64}}', 'finger_02' => '', 'finger_03' => '', 'finger_04' => '', 'finger_05' => '', 'finger_06' => '', 'finger_07' => '', 'finger_08' => '', 'finger_09' => '', 'finger_10' => ''],
        ],
        'obtenerCiudadano' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Datos básicos de un ciudadano y, si se indican, de su padre y madre en una sola llamada. `DNICiudadano` es obligatorio; `DNIPadre` y `DNIMadre` opcionales.",
            'cuerpo' => ['DNICiudadano' => '0501201900179', 'DNIPadre' => '0501199503745', 'DNIMadre' => '0501199914766'],
        ],
        'validaciondni' => [
            'carpeta' => 'inscripciones',
            'descripcion' => "Carnet de validación del DNI en PDF a partir del código del QR impreso en el documento (lo que sigue a `http://www.rnp.hn/valida/`). Incluye la foto del inscrito si el servicio la devuelve.\n\nRespuesta: `data[0]` es el PDF en Base64. 404 `IDENTIDAD_NO_ENCONTRADA` con el motivo del RNP si el código no corresponde a un DNI.",
        ],

        // 02 Certificados --------------------------------------------------------
        'obtenerValidarCertificado' => [
            'carpeta' => 'certificados',
            'descripcion' => "Valida el QR de un certificado de nacimiento y devuelve el PDF **con la marca de agua** institucional. `{guid}` es el identificador del QR.\n\nRespuesta: `data[0].Certificado` (PDF Base64), `GUID` y `DetalleError` (vacío si el certificado es válido). 404 `SIN_CERTIFICADO` si el RNP no devuelve el PDF.",
        ],
        'obtenerValidarCertificadoSinMarca' => [
            'carpeta' => 'certificados',
            'descripcion' => "Igual que `obtenerValidarCertificado/{guid}` pero devuelve el PDF original tal como lo entrega el RNP, sin marca de agua.",
        ],

        // 03 Catálogos -----------------------------------------------------------
        'obtenerPaises' => [
            'carpeta' => 'catalogos',
            'descripcion' => "Catálogo de países. `CodigoPais` filtra uno (por ejemplo `214`). $paginacion",
            'cuerpo' => ['CodigoPais' => '', 'MaxCount' => '100', 'SkipCount' => '1', 'Sorting' => ''],
        ],
        'obtenerDepartamentos' => [
            'carpeta' => 'catalogos',
            'descripcion' => "Departamentos de Honduras. `CodigoDepartamento` filtra uno (por ejemplo `16`). $paginacion",
            'cuerpo' => ['CodigoDepartamento' => '', 'MaxCount' => '100', 'SkipCount' => '1', 'Sorting' => ''],
        ],
        'obtenerMunicipios' => [
            'carpeta' => 'catalogos',
            'descripcion' => "Municipios de un departamento. `CodigoDepartamento` es el filtro habitual; `CodigoMunicipio` filtra uno solo. $paginacion",
            'cuerpo' => ['CodigoDepartamento' => '16', 'CodigoMunicipio' => '', 'MaxCount' => '100', 'SkipCount' => '1', 'Sorting' => ''],
        ],
        'obtenerBarrios' => [
            'carpeta' => 'catalogos',
            'descripcion' => "Barrios y colonias por departamento, municipio y ciudad. `CodigoBarrio` filtra uno; `Buscar` filtra por nombre. $paginacion\n\nEste catálogo sale de otro web service del RNP (`wsRNP_B`).",
            'cuerpo' => ['CodigoDepartamento' => '16', 'CodigoMunicipio' => '16', 'CodigoCiudad' => '05', 'CodigoBarrio' => '', 'Buscar' => '', 'MaxCount' => '100', 'SkipCount' => '1', 'Sorting' => ''],
        ],
        'obtenerGrupoEtnicos' => [
            'carpeta' => 'catalogos',
            'descripcion' => "Grupos étnicos. `CodigoGrupoEtnico` filtra uno. $paginacion",
            'cuerpo' => ['CodigoGrupoEtnico' => '', 'MaxCount' => '100', 'SkipCount' => '1', 'Sorting' => ''],
        ],
        'obtenerParentesco' => [
            'carpeta' => 'catalogos',
            'descripcion' => "Tipos de parentesco. `CodigoParentesco` filtra uno. $paginacion",
            'cuerpo' => ['CodigoParentesco' => '', 'MaxCount' => '100', 'SkipCount' => '1', 'Sorting' => ''],
        ],
        'obtenerCentrosDeEntrega' => [
            'carpeta' => 'catalogos',
            'descripcion' => "Centros de entrega del DNI por departamento y municipio, para elegir el destino de un traslado. $paginacion",
            'cuerpo' => ['CodigoDepartamento' => '03', 'CodigoMunicipio' => '12', 'MaxCount' => '100', 'SkipCount' => '1', 'Sorting' => 'desc'],
        ],

        // 04 Revisión del árbol --------------------------------------------------
        'RevisionArbolxPadre' => [
            'carpeta' => 'arbol',
            'descripcion' => "Inscripciones en las que la persona figura como padre o madre, para que revise su árbol. Los datos del otro progenitor y de contacto (`OP*`, `OM*`, `TelefonoContacto`, `CorreoContacto`) no se devuelven.",
        ],
        'RevisionArbolxInscripcion' => [
            'carpeta' => 'arbol',
            'descripcion' => "La inscripción de la persona con los padres registrados, para que confirme si son correctos. Misma reserva de datos de contacto que `RevisionArbolxPadre`.",
        ],
        'ActualizarRevisionArbolGen' => [
            'carpeta' => 'arbol',
            'descripcion' => "Registra el resultado de la revisión. `AprobadoXCiudadano` = `1` si aprueba, `0` si rechaza; `Comentarios` explica el motivo (obligatorio). `IdentidadRevisor`, `CorreoElectronico` y `Telefono` son de contacto. El origen se envía fijo como `PEI`.",
            'cuerpo' => ['NumeroIdentidad' => '{{DNI_PRUEBA}}', 'IdentidadRevisor' => '{{DNI_PRUEBA}}', 'AprobadoXCiudadano' => '1', 'Comentarios' => 'Prueba de comentario', 'CorreoElectronico' => 'correo@rnp.hn', 'Telefono' => '99990000'],
        ],

        // 05 Expedientes ---------------------------------------------------------
        'ObtenerExpedientes' => [
            'carpeta' => 'expedientes',
            'descripcion' => "Estado de un expediente CODEX por su identificador (por ejemplo `IN-16122024-6676` o `DIV-10122024-918`).\n\nEn `ExpedienteEstado`, `Estado` trae la descripción para el ciudadano y `EstadoOld` el estado técnico original.",
            'cuerpo' => ['idExpediente' => 'IN-16122024-6676'],
        ],

        // 06 Pre-registro y traslados --------------------------------------------
        'preregistro' => [
            'carpeta' => 'registros',
            'descripcion' => "Guarda una solicitud de pre-registro de una niña, niño o adolescente para su enrolamiento. Solo `DNI_NNA` es obligatorio; los demás campos se guardan tal como llegan. Los bloques `tercero_a_*` (persona asignada) y `tercero_v_*` (con quien vive) se crean únicamente si traen su `dni`.\n\nRespuesta: `data.PreRegistroNNA` con `id` y `dni_nna`. 409 `YA_EXISTE` si ya hay una solicitud pendiente para ese DNI.",
            'cuerpo' => [
                'OrigenDeclaracion' => 'App RNP Móvil',
                'DNI_Solicitante' => '0501199503745', 'NombresSolicitante' => 'Juan', 'PriApeSolicitante' => 'Pérez', 'SeApeSolicitante' => 'López',
                'TipoRelaSolicitante' => 'Padre', 'ParentescoSolicitante' => 'Directo',
                'DNI_NNA' => '0501201900179', 'Genero_NNA' => 'F', 'NombresNNA' => 'Ana', 'PriApeNNA' => 'Gómez', 'SeApeNNA' => 'Fernández', 'FechaNacNNA' => '2015-05-20',
                'DNI_Madre' => '0501199914766', 'NombresMadre' => 'María', 'PriApeMadre' => 'Rodríguez', 'SeApeMadre' => 'González',
                'IdCiudadDomicilioMadre' => 1, 'NombreCiudadDomicilioMadre' => 'Tegucigalpa', 'IdPaisDomicilioMadre' => 1, 'NombrePaisDomicilioMadre' => 'Honduras',
                'IdEstadoDomicilioMadre' => 2, 'NombreEstadoDomicilioMadre' => 'Francisco Morazán', 'IdColDomicilioMadre' => '12', 'NombreColDomicilioMadre' => 'Colonia Miraflores',
                'DireccionReferenciaNNA' => 'Calle Principal, Casa 123', 'TelefonoMadre' => '9999-9999', 'EmailMadre' => 'maria@example.com',
                'DNI_Padre' => '0501199503745', 'NombresPadre' => 'Carlos', 'PriApePadre' => 'Hernández', 'SeApePadre' => 'Mendoza',
                'IdCiudadDomicilioPadre' => 2, 'NombreCiudadDomicilioPadre' => 'San Pedro Sula', 'IdPaisDomicilioPadre' => 1, 'NombrePaisDomicilioPadre' => 'Honduras',
                'IdEstadoDomicilioPadre' => 1, 'NombreEstadoDomicilioPadre' => 'Cortés', 'IdColDomicilioPadre' => '34', 'NombreColDomicilioPadre' => 'Barrio El Centro',
                'TelefonoPadre' => '8888-8888', 'EmailPadre' => 'carlos@example.com',
                'NNAViveConPadres' => 1,
                'IdCiudadDomicilioNNA' => 3, 'NombreCiudadDomicilioNNA' => 'La Ceiba', 'IdPaisDomicilioNNA' => 1, 'NombrePaisDomicilioNNA' => 'Honduras',
                'IdEstadoDomicilioNNA' => 2, 'NombreEstadoDomicilioNNA' => 'Atlántida', 'idcoldomicilionna' => '25', 'NombreColDomicilioNNA' => 'Colonia El Porvenir',
                'EmailNNA' => 'ana.nna@example.com', 'IdGrupoEtnicoNNA' => 4, 'NombreGrupoEtnicoNNA' => 'Miskito',
                'TieneDiscapacidadNNA' => 0, 'MostrarDiscapacidadDNI' => 0,
                'NNADiscaFisicaMotora' => 'No', 'NNADiscaSensorialVisual' => 'No', 'NNADiscaSensorialAuditiva' => 'No', 'NNADiscaMentalPsiquica' => 'No', 'NNADiscaMentalIintelectual' => 'No', 'NNADiscaOtra' => 'No',
                'DNI_PerAutorizadaEntrega' => '0501199503744', 'NombresPerAutorizadaEntrega' => 'Lucía', 'PriApePerAutorizadaEntrega' => 'Martínez', 'SeApePerAutorizadaEntrega' => 'Reyes',
                'TipoRelaPerAutorizadaEntrega' => 'Tía', 'ParentescoPerAutorizadaEntrega' => 'Familiar',
                'correo' => 'correo@example.com', 'telefono' => '95525921', 'domicilio_completo' => 'San Pedro Sula, Cortés',
                'departamento_code' => '05', 'departamento_label' => 'Cortés', 'municipio_code' => '01', 'municipio_label' => 'San Pedro Sula',
                'city_code' => '01', 'city_label' => 'Ciudad', 'barrio_code' => '06', 'barrio_label' => 'Barrio', 'direccion_exacta' => 'Dirección exacta',
                'motivo_discrepancia' => 'Texto del motivo de la discrepancia',
                'tercero_a_dni' => '0501199503744', 'tercero_a_nombre' => 'Nombre del asignado', 'tercero_a_correo' => 'asignado@example.com', 'tercero_a_telefono' => '95522922',
                'tercero_a_domicilio_completo' => 'San Pedro Sula, Cortés', 'tercero_a_departamento_code' => '05', 'tercero_a_departamento_label' => 'Cortés',
                'tercero_a_municipio_code' => '01', 'tercero_a_municipio_label' => 'San Pedro Sula', 'tercero_a_city_code' => '01', 'tercero_a_city_label' => 'Ciudad',
                'tercero_a_barrio_code' => '06', 'tercero_a_barrio_label' => 'Barrio', 'tercero_a_direccion_exacta' => 'Dirección exacta del tercero asignado',
                'tercero_v_dni' => '0501199503748', 'tercero_v_nombre' => 'Nombre con quien vive', 'tercero_v_correo' => 'vive@example.com', 'tercero_v_telefono' => '95522923',
                'tercero_v_domicilio_completo' => 'San Pedro Sula, Cortés', 'tercero_v_departamento_code' => '05', 'tercero_v_departamento_label' => 'Cortés',
                'tercero_v_municipio_code' => '01', 'tercero_v_municipio_label' => 'San Pedro Sula', 'tercero_v_city_code' => '01', 'tercero_v_city_label' => 'Ciudad',
                'tercero_v_barrio_code' => '06', 'tercero_v_barrio_label' => 'Barrio', 'tercero_v_direccion_exacta' => 'Dirección exacta del tercero con quien vive',
            ],
        ],
        'obtenerPreRegistroNNA' => [
            'carpeta' => 'registros',
            'descripcion' => "Solicitud de pre-registro guardada para el DNI del menor, con los terceros asociados (`terceroAsignado`, `terceroVive`). `data.PreRegistroNNA` es `null` si no existe.",
            'ruta' => ['dni' => '0501201900179'],
        ],
        'traslado' => [
            'carpeta' => 'registros',
            'descripcion' => "Guarda una solicitud de traslado del lugar de entrega del DNI. `dni` es obligatorio; origen y destino se toman de `obtenerDNIParaTraslado` y `obtenerCentrosDeEntrega`. El servidor fija `fecha_inicio_gestion` y `estatus` = 0 (pendiente).\n\nRespuesta: `data.Traslado` con `id` y `dni`. 409 `YA_EXISTE` si el `num_secuencia` ya tiene una solicitud.",
            'cuerpo' => [
                'dni' => '0501199512345', 'num_secuencia' => '12345678',
                'codigo_departamento_origen' => '5', 'nombre_departamento_origen' => 'Cortés', 'codigo_municipio_origen' => '63', 'nombre_municipio_origen' => 'San Pedro Sula',
                'codigo_centro_entrega_origen' => '12345678', 'nombre_centro_entrega_origen' => '',
                'codigo_departamento_destino' => '20', 'nombre_departamento_destino' => 'USA', 'codigo_municipio_destino' => '01', 'nombre_municipio_destino' => 'Consulado Houston',
                'codigo_centro_entrega_destino' => '200110001', 'nombre_centro_entrega_destino' => '',
                'correo' => 'correo@example.com', 'telefono' => '99999999',
            ],
        ],
        'obtenerTraslado' => [
            'carpeta' => 'registros',
            'descripcion' => "Solicitud de traslado registrada para un DNI (origen, destino, contacto, fecha y `estatus`: 0 pendiente). 404 `NO_ENCONTRADO` si no hay solicitud.",
            'ruta' => ['dni' => '0501199512345'],
        ],

        // 07 Parámetros y RCM ----------------------------------------------------
        'obtenerParametros' => [
            'carpeta' => 'rcm',
            'descripcion' => "Todos los parámetros publicados a la app (`id`, `nombre`, `valor`), por ejemplo los umbrales de validación facial.",
        ],
        'obtenerValorParametro' => [
            'carpeta' => 'rcm',
            'descripcion' => "Un parámetro por su nombre. 404 `NO_ENCONTRADO` si no existe.",
            'ruta' => ['nombre' => 'ValFacial'],
        ],
        'obtenerListaRCM' => [
            'carpeta' => 'rcm',
            'descripcion' => "Lista paginada de Registros Civiles Municipales, ventanillas y kioskos con coordenadas, para el mapa de la app. Solo devuelve registros con latitud. Los filtros van como parámetros de consulta (active los que necesite); `foto` llega como URL completa.\n\nEnvelope propio: `{ \"success\": true, \"data\": { paginación de Laravel } }`.",
            'query' => [
                'id' => ['', 'Un RCM por id.'],
                'status' => ['', 'Estado (1 activo).'],
                'idDepto' => ['', 'Código de departamento.'],
                'idMunicipio' => ['', 'Código de municipio.'],
                'idClasificacion' => ['', 'Clasificación: RCM, ventanilla o kiosko (ver obtenerClasificacionRCM).'],
                'search' => ['', 'Busca por nombre o código.'],
                'with' => ['', 'Relaciones a incluir, por ejemplo Clasificacion.'],
                'sort' => ['', 'Columna de orden (por defecto created_at).'],
                'direction' => ['', 'asc o desc (por defecto desc).'],
                'per_page' => ['', 'Registros por página (por defecto 30).'],
            ],
        ],
        'obtenerDeptosRCM' => [
            'carpeta' => 'rcm',
            'descripcion' => "Departamentos de la tabla institucional (`id`, `codigodepto`, `nombredepto`), para los filtros del mapa.",
        ],
        'obtenerMunicipiosRCM' => [
            'carpeta' => 'rcm',
            'descripcion' => "Municipios de un departamento por su código (`codigodepto`).",
            'ruta' => ['codigoDepto' => '16'],
        ],
        'obtenerClasificacionRCM' => [
            'carpeta' => 'rcm',
            'descripcion' => "Clasificaciones de los puntos del mapa: RCM, ventanilla, kiosko.",
        ],

        // 08 Noticias ------------------------------------------------------------
        'obtenerNoticias' => [
            'carpeta' => 'noticias',
            'descripcion' => "Las 10 noticias más recientes (`data.news`), en el idioma activo del panel.",
        ],
        'obtenerCategorias' => [
            'carpeta' => 'noticias',
            'descripcion' => "Categorías de noticias (`data.categorias`).",
        ],
        'noticia' => [
            'carpeta' => 'noticias',
            'descripcion' => "Detalle de una noticia por su id (`data.news`). 404 `NO_ENCONTRADO` si no existe.",
        ],

        // 09 Tickets -------------------------------------------------------------
        'category' => [
            'carpeta' => 'tickets',
            'descripcion' => "Categorías de tickets con su color y el nombre de la categoría padre (`data.category`).",
        ],
        'ticketstatus' => [
            'carpeta' => 'tickets',
            'descripcion' => "Estados posibles de un ticket (`data.status`).",
        ],
        'ticket' => [
            'carpeta' => 'tickets',
            'descripcion' => "Resumen de tickets: los 10 más recientes, 10 por estado y porcentajes del día (`analytics`). Filtros opcionales: `search` (nombre o número de ticket) y `period` (`today`, `week`, `month`, `progress`, `closed`, `hold`).",
            'cuerpo' => ['search' => '', 'period' => ''],
        ],
        'ticket_create' => [
            'carpeta' => 'tickets',
            'descripcion' => "Crea un ticket desde la app. Todos los campos del ejemplo son obligatorios salvo `attachments`, que acepta una imagen en Base64 (con o sin prefijo `data:image/...`). El ticket queda con tipo `RNPMovil`, estado 1 y sin asignar.\n\nErrores de validación: HTTP 200 con `status: 0` y el mensaje.",
            'cuerpo' => ['dni' => '{{DNI_PRUEBA}}', 'name' => 'Nombre de prueba', 'email' => 'prueba@example.com', 'subject' => 'Ticket desde la app', 'description' => 'Descripción del problema', 'mobile_no' => '88836003', 'latitud' => '15.0110208', 'longitud' => '-88.866816', 'attachments' => '{{FOTO_BASE64}}'],
        ],
        'ticket_update' => [
            'carpeta' => 'tickets',
            'descripcion' => "Actualiza un ticket por `id`. `mobile_no` debe ir en formato internacional (`+504...`). Si el estado pasa a `Closed` se envía el correo de cierre. Los adjuntos van como archivos (`attachments[]`).",
            'cuerpo' => ['id' => 1, 'name' => 'Nombre de prueba', 'email' => 'prueba@example.com', 'category_id' => 1, 'is_assign' => 0, 'subject' => 'Ticket actualizado', 'status' => 'In Progress', 'description' => 'Descripción actualizada', 'mobile_no' => '+50488836003'],
        ],
        'ticket_delete' => [
            'carpeta' => 'tickets',
            'descripcion' => "Elimina un ticket por `id`.",
            'cuerpo' => ['id' => 1],
        ],
        'openticket' => [
            'carpeta' => 'tickets',
            'descripcion' => "Detalle de un ticket por `id` con su conversación (`conversion`) y adjuntos.",
            'cuerpo' => ['id' => 1],
        ],
        'replayticket' => [
            'carpeta' => 'tickets',
            'descripcion' => "Responde un ticket como agente. Requiere un usuario del panel autenticado con permiso *ticket reply*; con solo la llave de API responde `User does not exist`. Se mantiene por compatibilidad.",
            'cuerpo' => ['ticket_id' => 1, 'reply_description' => 'Respuesta del agente'],
        ],

        // 10 Push ----------------------------------------------------------------
        'PushToken' => [
            'carpeta' => 'push',
            'descripcion' => "Registra el token Expo de la instalación o lo reactiva si ya existía. Respuesta: `{ \"ok\": true, \"action\": \"inserted\" | \"updated\", \"id\": n }`.",
            'cuerpo' => ['expoToken' => 'ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]'],
        ],
        'PushNotification' => [
            'carpeta' => 'push',
            'descripcion' => "Envía una noticia a todos los tokens activos y desactiva los que Expo rechace. `blog_id` es el id de la noticia que abrirá la app (`myapp://noticia/{blog_id}`). 404 `{ \"ok\": false }` si no hay tokens activos.",
            'cuerpo' => ['blog_id' => 1, 'title' => 'Prueba desde Postman', 'body' => 'Este mensaje fue enviado manualmente'],
        ],

        // 11 Correo --------------------------------------------------------------
        'sendmail' => [
            'carpeta' => 'correo',
            'descripcion' => "Envía un correo HTML. `clientEmail` es el destinatario; `ccemail` y `bccemail` admiten varios separados por coma; `image` es opcional en Base64; `tipomail` = `atencion` usa la cuenta de Atención al Ciudadano, cualquier otro valor la institucional.\n\nRespuesta: `{ \"message\": \"Correo enviado con éxito\" }`. 502 `CORREO_NO_ENVIADO` si el SMTP falla.",
            'cuerpo' => ['clientEmail' => 'destinatario@example.com', 'ccemail' => '', 'bccemail' => '', 'subject' => 'Correo de prueba', 'body' => '<p><strong>Prueba de texto HTML</strong></p>', 'image' => '', 'tipomail' => ''],
        ],

        // 12 Atención al ciudadano -----------------------------------------------
        'post_atencion_ciudadano' => [
            'carpeta' => 'atencion',
            'descripcion' => "Guarda un reporte de atención al ciudadano. Todos los campos son opcionales; los booleanos aceptan `true`/`false` o `1`/`0`. `sexo` es `F` o `M`; `edad` entre 0 y 120; `fecha_incidente` en `AAAA-MM-DD`.\n\nRespuesta: 201 `{ \"success\": true, \"message\": \"Reporte registrado correctamente\", \"data\": {...} }`.",
            'cuerpo' => [
                'anonimo' => false, 'nombre_completo' => 'Nombre de prueba', 'dni' => '{{DNI_PRUEBA}}', 'correo' => 'prueba@example.com', 'telefono' => '95997273', 'sexo' => 'F', 'edad' => 25,
                'perfil_padre_madre' => false, 'perfil_maestro_docente' => false, 'perfil_tutor_encargado' => false, 'perfil_otro' => true, 'perfil_otro_texto' => 'Hermana',
                'trato_inadecuado' => false, 'ausencia_personal' => false, 'tiempo_espera_excesivo' => false, 'incumplimiento_horario_laboral' => true,
                'falla_tecnica_sistema' => false, 'problemas_conectividad' => false, 'lentitud_procesamiento' => false, 'error_ingreso_informacion' => true,
                'falta_accesibilidad' => false, 'condiciones_limpieza' => false, 'riesgos_seguridad_salud' => true,
                'fecha_incidente' => '2026-06-05', 'sede_lugar' => 'RNP San Pedro Sula', 'descripcion' => 'Descripción del incidente reportado por el ciudadano.',
            ],
        ],

        // 13 Kiosko --------------------------------------------------------------
        'listakioskos' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Lista de kioskos registrados con su código y ubicación.",
        ],
        'defunciones' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Inscripciones de defunción asociadas a un DNI.",
            'ruta' => ['dni' => '0801192500270'],
        ],
        'matrimonios' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Inscripciones de matrimonio asociadas a un DNI.",
            'ruta' => ['dni' => '0801192500270'],
        ],
        'ArbolGenealogico' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Árbol genealógico completo de un DNI, versión del web service de kioskos.",
        ],
        'lugaresentregadni' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Lugares de entrega del DNI disponibles para un kiosko, por su código (por ejemplo `0501PVALLE`).",
            'ruta' => ['codigoKiosko' => '0501PVALLE'],
        ],
        'RecuperarUltimoDNI' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Datos del último DNI emitido a una persona (vigencia, lugar de entrega).",
        ],
        'ComparaFotoInscrito' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Comparación facial en kiosko. $fotoBase64",
            'cuerpo' => ['NumeroIdentidad' => '{{DNI_PRUEBA}}', 'imgFoto' => '{{FOTO_BASE64}}'],
        ],
        'ComparaHuellaInscrito' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Comparación de una huella (WSQ Base64) contra la registrada. El dedo se envía fijo como `Digito` = 0.",
            'cuerpo' => ['NumeroIdentidad' => '{{DNI_PRUEBA}}', 'imgHuella' => '{{HUELLA_WSQ_BASE64}}'],
        ],
        'CertificadoMatrimonio' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Certificado de matrimonio en PDF (Base64) para un recibo TGR pagado. `identidadConsultante` es quien lo solicita en el kiosko.",
            'cuerpo' => ['numeroIdentidad' => '{{DNI_PRUEBA}}', 'identidadConsultante' => '{{DNI_PRUEBA}}', 'numeroRecibo' => '13962482'],
        ],
        'CertificadoDefuncion' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Certificado de defunción en PDF (Base64) para un recibo TGR pagado.",
            'cuerpo' => ['numeroIdentidad' => '0801192500270', 'identidadConsultante' => '{{DNI_PRUEBA}}', 'numeroRecibo' => '13962482'],
        ],
        'crearReciboTGR' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Creación del recibo TGR para el cobro en kiosko. **Pendiente de habilitar**: mientras tanto responde el marcador acordado `{ \"Estado\": \"true\" }` con mensaje `Proximamente`.",
            'cuerpo' => ['numeroIdentidad' => '{{DNI_PRUEBA}}', 'esTerceraEdad' => 'false', 'tipoCertificacion' => '6', 'montoTotal' => '200'],
        ],
        'RecuperarReciboTGR' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Datos y estado de pago de un recibo TGR por su número.",
            'cuerpo' => ['numeroIdentidad' => '{{DNI_PRUEBA}}', 'numeroRecibo' => '13962482'],
        ],
        'ValidarReciboTGR1ConOrigen' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Valida que un recibo TGR corresponda al DNI, al tipo de certificación y al departamento y municipio donde se emite.",
            'cuerpo' => ['numeroRecibo' => '13962482', 'numeroIdentidad' => '{{DNI_PRUEBA}}', 'tipoCertificacion' => '6', 'codigoDepartamentoEmision' => '05', 'codigoMunicipioEmision' => '01'],
        ],
        'ComprobanteReposicionDNI' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Comprobante de la solicitud de reposición del DNI (número de seguimiento, recibo, lugar de entrega y referencia de pago).",
            'cuerpo' => ['NumeroIdentidad' => '{{DNI_PRUEBA}}', 'NumeroSeguimiento' => '082705010374520201216132211036', 'NumeroRecibo' => '13951109', 'CodigoUbicacionEntrega' => '0501', 'NumeroReferencia' => '4636519'],
        ],
        'ReimpresionReposicionDNI' => [
            'carpeta' => 'kiosko',
            'descripcion' => "Reimpresión del comprobante de reposición por su `CodigoGUID`.",
            'cuerpo' => ['NumeroIdentidad' => '{{DNI_PRUEBA}}', 'CodigoGUID' => '48EA06A7D09A43BFB0C0242E2053009D'],
        ],

        // 14 Wallet --------------------------------------------------------------
        'obtenerPaseWalletNacimiento' => [
            'carpeta' => 'wallet',
            'descripcion' => "Genera los pases de la certificación de nacimiento. Respuesta: `{ \"data\": [ { \"PaseApple\": \"...\", \"PaseGoogle\": \"...\" } ] }`; `PaseApple` es el `.pkpass` en Base64 (o su URL si el servidor está en modo `url`) y `PaseGoogle` el enlace *Save to Google Wallet*. Una plataforma deshabilitada llega como cadena vacía.\n\n400 `DNI mal formado`, 404 `data: []` sin certificación, 502 si falla la fuente oficial. Nunca se registra el pase en la bitácora.",
        ],
        'obtenerPkpassWalletNacimiento' => [
            'carpeta' => 'wallet',
            'descripcion' => "Descarga un `.pkpass` generado en modo `url` (`Content-Type: application/vnd.apple.pkpass`). Solo aplica cuando `WALLET_APPLE_RETURN_MODE=url`.",
        ],
    ],
];
