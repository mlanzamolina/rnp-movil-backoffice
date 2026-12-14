# API RNP MÓVIL v2

`/api/v2/...` es la API vigente y todo lo nuevo se agrega ahí. Conserva **los mismos
nombres, verbos y parámetros** que la API histórica: para migrar la app basta con
cambiar la raíz de `/api` a `/api/v2`. Las rutas v1 (`/api/...`) siguen respondiendo
igual para las instalaciones que aún no actualizan; se retiran borrando la última
línea de `routes/api.php`.

- Tabla completa de rutas: [API-V2-rutas.md](API-V2-rutas.md) (generada).
- Colección Postman con datos de prueba y cada endpoint explicado:
  [postman/API-App-RNP.postman_collection.json](postman/API-App-RNP.postman_collection.json) (generada).
- Ambas se regeneran con `php artisan api:postman`; la prueba `RutasApiTest` falla si
  quedan desactualizadas o si una ruta no tiene su explicación en
  `resources/postman/endpoints.php`.

## 1. Contrato

**Encabezados en toda petición:** `X-API-KEY` (llave del panel, ligada a una versión y
a una lista de nombres de ruta), `X-Instalacion-Id` (UUID de la instalación, para el
límite por instalación) y `Authorization: Bearer <tokenSesion>` (sesión de dispositivo;
obligatorio solo cuando el nivel está en modo estricto). Las consultas por token llevan
además `X-Token-Consulta`.

**Encabezado opcional `X-Diagnostico`:** cuando la app no logra crear la sesión, sus
peticiones salen sin `Authorization` y con el código corto del motivo (por ejemplo
`E103-16`; la tabla está en `docs/CODIGOS-DIAGNOSTICO.md` del repositorio de la app). El
servidor lo anota como `sesion_no_creada` en `laravel.log`, una vez al día por IP y
código, y cuenta los `E103-16` (cuota de Play Integrity agotada en el teléfono).

**Respuesta de éxito**, idéntica en v1 y v2:

```json
{ "message": { "success": ["Título"] }, "data": [ ... ] }
```

Conservan su envelope propio: tickets (`{status, message, data}`), push (`{ok, ...}`),
`obtenerListaRCM` (`{success, data}`), `post_atencion_ciudadano` (`{success, message, data}`)
y wallet.

**Errores en v2**, siempre `{ "codigo": "...", "mensaje": "..." }`:

| HTTP | codigo | Cuándo |
|---|---|---|
| 400 | `SOLICITUD_INVALIDA`, `DESAFIO_INVALIDO`, `VALOR_NO_VALIDO` | Validación de parámetros (primer mensaje) |
| 401 | `NO_AUTORIZADO` | X-API-KEY ausente, inválida o expirada |
| 401 | `SESION_REQUERIDA`, `SESION_EXPIRADA`, `SESION_INVALIDA`, `TOKEN_EXPIRADO`, `TOKEN_INVALIDO` | Sesión de dispositivo / token de consulta |
| 403 | `PERMISO_DENEGADO` | La llave no tiene la ruta o no es de esta versión |
| 403 | `ATESTACION_FALLIDA`, `PROPOSITO_INCORRECTO` | Atestación / token de otro propósito |
| 404 | `NO_ENCONTRADO`, `IDENTIDAD_NO_ENCONTRADA`, `SIN_CERTIFICADO` | Recurso, DNI o PDF inexistente; `{dni}` que no tiene 13 dígitos |
| 409 | `YA_EXISTE` | Pre-registro o traslado duplicado |
| 426 | `ACTUALIZAR_APP` | Versión menor a la mínima |
| 429 | `LIMITE_EXCEDIDO` (+ `Retry-After`) | Límite por instalación o IP |
| 502 | `SERVICIO_NO_DISPONIBLE`, `CORREO_NO_ENVIADO` | Web service del RNP o SMTP caídos |
| 503 | `VERIFICACION_NO_DISPONIBLE` | `dispositivo/sesion`: Google no pudo verificar la atestación (cuota diaria de Play Integrity agotada o servicio caído) |

En v1 los errores conservan sus formas históricas: `{"error": "..."}` con 500 para el
web service y `{"data": null, "message": {"error": [...]}}` con 422 para validación y
negocio.

## 2. Niveles y límites

| Nivel | Qué agrupa | Límite por minuto (instalación / IP) |
|---|---|---|
| A | Datos personales por DNI y acciones con impacto | 10 / 30 |
| B | Escritura (pre-registro, traslados, tickets, atención, push token) | 5 / 20 |
| C | Catálogos, parámetros, RCM, noticias, certificados | 60 / 120 |

`obtenerIdentidadxCodigoBarras` usa el límite B. Desafío 10 por IP; sesión 5 / 5; token
5 por minuto y 20 por hora por instalación. Todos se ajustan en Ajustes > Seguridad API
Móvil.

## 3. Solo en v2: sesión de dispositivo y token por escaneo

| Método | Ruta | Nombre | Extra |
|---|---|---|---|
| GET | `dispositivo/desafio` | `v2.dispositivo.desafio` | — |
| POST | `dispositivo/sesion` | `v2.dispositivo.sesion` | atestación o `X-Dev-Bypass` en apptest |
| POST | `token` | `v2.token` | Bearer |
| GET | `certificadoNacimiento` | `v2.certificadoNacimiento` | Bearer + `X-Token-Consulta` |
| GET | `arbolGenNuclear` | `v2.arbolGenNuclear` | Bearer + `X-Token-Consulta` |
| GET | `paseWallet` | `v2.paseWallet` | Bearer + `X-Token-Consulta` |

El detalle de cada paso (cuerpos, respuestas, errores) está en la carpeta 00 de la
colección Postman.

**Cuota de Play Integrity.** Cada sesión de Android gasta una verificación en los
servidores de Google, que por defecto permite 10.000 al día por proyecto (y otras 10.000
peticiones de token desde los teléfonos, en una bolsa aparte). El backend cuenta las
verificaciones del día (`App\Services\Movil\UsoPlayIntegrity`, en caché, aproximado) y
las muestra en Seguridad API Móvil, tarjeta "Cuota diaria de Play Integrity": disponibles,
usadas, límite y hora de reinicio (medianoche del Pacífico, mostrada en hora de Honduras).
`movil:alertas` avisa al pasar el 80 % y cuando Google rechaza por cuota. Si Google
rechaza, queda `play_integrity_cuota` en `laravel.log` y la app recibe 503
`VERIFICACION_NO_DISPONIBLE`. La cifra oficial está en Google Cloud Console; el aumento
de cuota se pide a Google y luego se ajusta `MOVIL_PLAY_CUOTA_DIARIA` en el `.env`.

## 4. Estructura del código

- `routes/api.php`: las rutas históricas se definen una sola vez y se registran bajo
  `/v2` (nombres `v2.*`, `{dni}` de 13 dígitos) y sin prefijo (v1).
- `app/Http/Controllers/Api/V2/*`: un controlador por recurso; cada método público
  corresponde a una ruta (lo verifica `RutasApiTest`).
- `app/Services/Soap/RnpSoapClient.php`: único punto SOAP → REST; servicios en
  `config/soap.php` (`principal`, `barrios`, `kiosko`, `huella`).
- `bootstrap/app.php`: conversión de excepciones al contrato de error por versión.
- `app/Http/Middleware/ValidateApiKey.php`: llave, versión, permisos por nombre de ruta y
  bitácora sin secretos ni Base64.
- `resources/postman/endpoints.php`: explicación y datos de prueba de cada endpoint;
  `app/Console/Commands/ApiPostman.php` los convierte en la colección y la tabla.

## 5. Despliegue

1. Crear la llave v2 en Ajustes > Apikey (versión v2) y marcar los nombres `v2.*` que use
   la app; las llaves v1 existentes siguen funcionando sin cambios.
2. `.env`: `wsRNP_I`, `wsRNP_B`, `wsRNP_Kiosko`, `wsRNPHuella`, `CodigoInstitucion`,
   `CodigoSeguridad`, `UsuarioInstitucion`, `transaction_number`, `transaction_client`
   (ver `.env.example`). `SOAP_TIMEOUT` (60 s) y `SOAP_VERIFICAR_SSL` opcionales.
3. `php artisan config:cache && php artisan route:cache`.
4. Retiro de v1: borrar la última línea de `routes/api.php` (`$rutas();`).
