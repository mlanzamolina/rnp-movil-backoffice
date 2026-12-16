# Migración a Laravel 13 + PHP 8.5 — Fase 1: Auditoría

Fecha: 2026-12-15 · Rama: `upgrade/laravel-13-php-85` · Respaldo: etiqueta `respaldo/pre-laravel-13` (commit `34bcff5`).

## 1. Estado actual

| Elemento | Valor |
|---|---|
| Laravel | 11.48.0 (estructura L11: `bootstrap/app.php` con `Application::configure`) |
| PHP local | 8.5.13 TS (XAMPP `C:\xampp_85_OK`), `composer.json` declara `^8.2` |
| Composer | 2.9.7 (Packagist avisa que está desactualizado) |
| BD local | MariaDB 10.11.19, base `appnews2` (67 tablas) |
| BD producción | Oracle 19c vía **OCI8** (`yajra/laravel-oci8` + `yajra/laravel-pdo-via-oci8`, PDO en espacio de usuario). **No usa PDO_OCI.** |
| Conexiones Oracle | `oracle` y `oracle3` en `config/oracle.php` (`DB_HOST2…`, `DB_HOST3…`). `oracle3` no se usa en el código. Ningún modelo fija `$connection`: en producción todo va a la conexión por defecto. |
| Tamaño | 372 PHP en `app/`, 45 en `Modules/` (módulo ShortLinks), 467 vistas, 875 rutas (141 bajo `api/`) |
| Pruebas | 25 archivos, 94 pruebas |

Particularidades de estructura que se conservan:

- `bootstrap/providers.php` y `config/app.php` registran a mano proveedores del framework y de paquetes (estilo L10). Funciona en L13.
- `App\Providers\RouteServiceProvider` carga `routes/web.php` y `routes/api.php` con los limitadores de RNP MÓVIL.
- Manejo de errores de API en `bootstrap/app.php` (`withExceptions`): contratos `{codigo, mensaje}` (v2) y formas históricas (v1).
- La app se publica desde la raíz del proyecto (`index.php` + `.htaccess` que bloquea `app/`, `config/`, `storage/…`).
- `app/Http/Kernel.php`, `app/Console/Kernel.php` y `app/Exceptions/Handler.php` son restos de L10; L11+ no los usa.

## 2. Línea base antes de migrar (Laravel 11 + PHP 8.5)

- `php artisan about`: arranca. Única advertencia: `PDO::MYSQL_ATTR_SSL_CA` obsoleta en PHP 8.5 (`config/database.php:62`).
- `php artisan route:list`: **ya falla antes de migrar**. Las rutas publicadas de Chatify (`routes/chatify/*.php`) usan la sintaxis `'MessagesController@…'` y `route:list` no puede reflejar la clase. Las rutas se volcaron con un script propio: 875 rutas.
- Pruebas (SQLite en memoria): **94 pruebas, 78 aprobadas, 15 errores, 1 fallo**. Los 16 fallos necesitan base de datos real: las migraciones usan `ALTER TABLE … MODIFY` (solo MySQL) y `ExampleTest` consulta `settings`. Todas las pruebas de API móvil, SOAP y Wallet pasan.
- `php -l` con PHP 8.5 sobre 619 archivos: sin errores ni obsoletos de compilación.

> **Peligro:** `phpunit.xml` tiene comentado `DB_CONNECTION=sqlite`. Las pruebas de `tests/Feature/Auth` usan `RefreshDatabase`: un `php artisan test` normal ejecuta `migrate:fresh` sobre `appnews2` y **borra la base local**. Ejecutar siempre con `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` en el entorno del proceso.

## 3. Dependencias

Todas las dependencias tienen versión compatible con Laravel 13 + PHP 8.5 salvo `paytm/js-checkout` (solo `dev-master`, sin requisitos declarados: instala igual).

Paquetes que bloquean Laravel 13 (`composer prohibits laravel/framework ^13.0`): anhskohbo/no-captcha, artesaos/seotools, barryvdh/laravel-debugbar, barryvdh/laravel-dompdf, barryvdh/laravel-snappy, bestmomo/nice-artisan, kkomelin/laravel-translatable-string-exporter, lab404/laravel-impersonate, laravel/sail, laravel/sanctum, laravel/slack-notification-channel, laravel/socialite, laravel/telescope, laravel/tinker, laravel/ui, livewire/livewire (indirecto), maatwebsite/excel, opcodesio/log-viewer, pragmarx/google2fa-laravel, scyllaly/hcaptcha, spatie/flare-client-php (indirecto), spatie/laravel-database-mail-templates, spatie/laravel-google-calendar, spatie/laravel-html, spatie/laravel-ignition, spatie/laravel-permission, spatie/laravel-sluggable, stevebauman/location, yajra/laravel-datatables-*, yajra/laravel-oci8.

Salto mínimo necesario (se evita subir versión mayor cuando la misma mayor ya soporta L13):

| Paquete | Instalado | Destino | Tipo |
|---|---|---|---|
| laravel/framework | 11.48.0 | ^13.0 | mayor (objetivo) |
| laravel/tinker | 2.11.0 | ^3.0 | mayor (lo pide la guía oficial) |
| yajra/laravel-oci8 | 11.0.0 (fijado `"11"`) | ^13.0 | mayor; requiere `ext-oci8 >= 3.0.1`, PHP ^8.3 |
| yajra/laravel-datatables (+ oracle, buttons, html, editor, export, fractal) | 11.x | ^13.0 | mayor; sin cambios incompatibles según el autor |
| barryvdh/laravel-debugbar | 3.16.5 | ^4.0 | mayor; 3.x no soporta L13; el paquete pasa a `fruitcake/laravel-debugbar` |
| bestmomo/nice-artisan | 1.8.0 (fijado) | ^2.3 | mayor; 2.3+ exige L13 |
| pragmarx/google2fa-laravel | 2.3.0 | ^3.0 | mayor; validar en ejecución |
| spatie/laravel-permission | 6.24.0 | 6.25.x | misma mayor (se evita 7/8) |
| maatwebsite/excel | 3.1.67 | ^4.0 | mayor: 3.1.70 admite L13, pero exige PhpSpreadsheet 1.30, que declara PHP < 8.5 (detectado en la Fase 2) |
| munafio/chatify | 1.6.3 | 1.6.4 | misma mayor (se evita la reescritura v2) |
| spatie/laravel-sluggable | 3.7.5 | 3.8.x | misma mayor (se evita 4–6) |
| nwidart/laravel-modules | 12.0.5 | 12.0.6 | misma mayor; validar en ejecución (la tabla oficial recomienda ^13 para L13) |
| resto | — | misma mayor | lo permite la restricción actual de `composer.json` |

Sin restricción de Laravel declarada (instalan, pero hay que probarlos en ejecución): `paytm/js-checkout`, `rachidlaasri/laravel-installer`.

Todos los paquetes se usan en el código; no se elimina ninguno.

## 4. Archivos que necesitan cambios

| Archivo | Cambio | Motivo |
|---|---|---|
| `composer.json` | restricciones de la tabla anterior; `php` a `^8.3` | Laravel 13 exige PHP ^8.3 |
| `config/database.php:62` | `Pdo\Mysql::ATTR_SSL_CA` en PHP ≥ 8.5 | constante obsoleta en 8.5 |
| `bootstrap/providers.php`, `config/app.php` | proveedor/alias de Debugbar si v4 cambia de espacio de nombres | debugbar 4 |
| 6 controladores (13 líneas `curl_close`) | quitar `curl_close()` | obsoleta en 8.5, no hace nada desde 8.0 |
| `app/DataTables/DocumentGenratorDataTable.php:27,31` | URL explícita del POST en vez de `route('document.status')` | ver riesgo R2 |
| `tests/Unit/Wallet/ApplePassServiceTest.php:46` | quitar `imagedestroy()` | obsoleta en 8.5 |

## 5. Riesgos

| # | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R1 | El driver Oracle 13.x usa `isVersionAboveOrEqual('12c')`: con `server_version=19c` **toda la paginación y cada `first()` pasan de subconsultas ROWNUM a `OFFSET … FETCH NEXT`**. Hoy (11.x) solo usa FETCH si el valor es exactamente `'12c'`. | Alto (SQL distinto en producción) | Oracle 19c soporta FETCH. Validar en un Oracle de pruebas: 18 `paginate()`, 44 DataTables y consultas con `first()`. Alternativa de reversión rápida sin código: ninguna recomendada (bajar `server_version` afecta otras funciones). |
| R2 | Laravel 12+: con nombres de ruta repetidos gana la **primera** ruta registrada, no la última. `route('document.status')` pasaría de `POST document/status/{id}` a `GET document-status/{id}` y el interruptor de estado de documentos (POST desde `custom.js`) daría 405. | Medio | Generar la URL del POST explícitamente sin renombrar rutas. Otros nombres repetidos (`obtenerArbolGenealogico`, `v2.obtenerArbolGenealogico`, `validaciondni`) no se usan con `route()`. |
| R3 | No hay OCI8 en Windows: Oracle no se puede probar en local. | Alto | Validar en un servidor Oracle Linux 9 de pruebas, o instalar OCI8 (PECL) + Instant Client en Windows con credenciales de pruebas. |
| R4 | Paquetes sin restricción de Laravel (`paytm/js-checkout`, `rachidlaasri/laravel-installer`) y saltos mayores (debugbar, nice-artisan, google2fa, tinker, yajra). | Medio | Arranque de la app, `route:list`, pruebas y revisión manual de las pantallas afectadas. |
| R5 | `composer install` local exige `--ignore-platform-req=ext-oci8` (ya ocurre hoy). | Bajo | Documentado; producción tiene OCI8. |

Cambios de la guía oficial 11→12→13 que **no afectan** a este proyecto (verificado):

- Sesión: `config/session.php` no define `serialization`; el framework usa `'php'` por defecto → las sesiones no se invalidan.
- Caché: `config/cache.php` no define `serializable_classes` → `null`, deserialización sin restricción como hoy. Prefijos de caché y cookie ya fijados en la configuración.
- CSRF (`PreventRequestForgery`): la verificación de origen es una vía adicional de aceptación; no es más estricta. La lista `except` se respeta.
- UUIDv7, Carbon 3 (ya instalado), disco `local` (definido explícitamente), `upsert`, `JobAttempted`, `QueueBusy`, contratos de caché/cola: no se usan.
- MariaDB 10.3+ es el mínimo de L13 (local 10.11).

## 6. Problemas previos detectados (no los causa la migración; no se corrigen sin autorización)

Detectados por análisis estático; pendientes de confirmar contra cada motor:

- Fallan en Oracle: `EventController.php:37,38,46` (`MONTH()`), `TicketConversionController.php:81` (`FIND_IN_SET`), `MovilAlertas.php:32,50` (`having` sobre alias; comando programado cada hora).
- Fallan en MySQL: `RegistrosNnaController.php:103–123` (`TRUNC`, `TO_DATE` sin rama por motor).
- `tickets.status` es VARCHAR y se compara con enteros (`DashboardController`, `Ticket.php`): en Oracle puede dar ORA-01722.
- Vistas `reports/marcajesExcel` y `marcajesPDF` comparan el **nombre** de la conexión (`=== 'oracle'`), no el driver.
- `route:list` falla por las rutas de Chatify con cadena `'Controlador@método'`.
- La entrada PSR-4 `Google\\` apunta a `google-api-php-client--PHP7.4/src/`, que no existe.
- 16 modelos usan `protected $dates` (sin efecto desde Laravel 10).

## 7. Plan de migración

1. **Dependencias**: cambiar solo las restricciones necesarias y ejecutar `composer update` limitado a los paquetes bloqueantes con `-W` (no actualiza el resto).
2. **Framework**: aplicar los cambios de las guías 11→12 y 12→13 que afecten al código (sección 5).
3. **PHP 8.5**: corregir los obsoletos de la sección 4.
4. **Validación local**: `composer validate`, `check-platform-reqs`, `about`, volcado de rutas comparado con la línea base, pruebas en SQLite comparadas con la línea base, arranque contra MariaDB `appnews2`.
5. **Oracle**: validar en un entorno Oracle de pruebas (R1, R3) antes de producción.
6. **Informe final y procedimiento de despliegue/reversión** para Oracle Linux 9.
