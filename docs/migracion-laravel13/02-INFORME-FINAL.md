# Migración a Laravel 13 + PHP 8.5: informe final

Fecha: 2026-12-15 · Rama: `upgrade/laravel-13-php-85` (sin commits todavía) · Versión anterior: etiqueta `respaldo/pre-laravel-13` (`34bcff5`).
Documentos relacionados: [01-AUDITORIA.md](01-AUDITORIA.md), [03-DESPLIEGUE.md](03-DESPLIEGUE.md).

## A. Estado de la actualización

| | Antes | Ahora |
|---|---|---|
| Laravel | 11.48.0 | **13.47.0** |
| PHP (local) | 8.5.13 | 8.5.13; `composer.json` exige `^8.3` |
| Arranque (`artisan about`) | advertencia `PDO::MYSQL_ATTR_SSL_CA` | sin advertencias |
| Rutas | 875 | 875: mismas URI, nombres y middleware de la app y la API |
| Pruebas (SQLite en memoria) | 78/94, 3 obsoletos | 78/94, 0 obsoletos (mismos 16 fallos previos) |
| Avisos de seguridad (`composer audit`) | ~150 (incluido un crítico de autenticación de Laravel) | 1: `tecnickcom/tcpdf` (medio; la corrección exige la versión mayor 7) |
| Huecos de seguridad previos | consola Artisan y actualizador accesibles sin sesión | cerrados (sección F) |

Pendiente: validación contra **Oracle 19c** en un servidor de pruebas (no hay OCI8 en Windows) y confirmar R6 con el equipo de la app móvil.

## B. Dependencias

`composer update` limitado a los 32 paquetes que bloqueaban Laravel 13 más sus dependencias (`-W`): 8 instalaciones, 127 actualizaciones, 4 bajas. Ningún paquete usado por la app se eliminó.

| Paquete | Antes | Ahora | Nota |
|---|---|---|---|
| laravel/framework | 11.48.0 | 13.47.0 | objetivo |
| laravel/tinker | 2.11 | 3.2.0 | lo pide la guía oficial |
| yajra/laravel-oci8 | 11.0.0 | 13.16.0 | ver R1 y R6 |
| yajra/laravel-datatables (+ oracle, buttons, html, editor, export, fractal) | 11.x | 13.x | config compatible |
| barryvdh/laravel-debugbar | 3.16 | 4.4.5 | espacio de nombres `Fruitcake\LaravelDebugbar` |
| bestmomo/nice-artisan | 1.8.0 | 2.3.1 | URL `/rnp_artisan` → `/niceartisan`; ver F1 |
| pragmarx/google2fa-laravel | 2.3 | 3.0.1 | mismas clases y configuración; la app no cambia |
| maatwebsite/excel | 3.1.67 | 4.0.7 | obligatorio: PhpSpreadsheet 1.x no admite PHP 8.5 |
| phpoffice/phpspreadsheet | 1.29 | 5.13.0 | vía Excel 4 |
| symfony/* | 7.x | 7.4 / 8.x | vía Laravel 13 |
| phpunit/phpunit, nunomaduro/collision | 11.0 / 8.8 | 11.5.58 / 8.9.6 | misma mayor |

Bajas automáticas (nadie las requiere ya y la app no las usa): `livewire/livewire`, `ezyang/htmlpurifier`, `symfony/polyfill-uuid`, `thecodingmachine/safe`. Alta indirecta: `laravel/sentinel` (lo exige Telescope; solo actúa en `APP_ENV=local` detrás de proxies).

## C. Archivos modificados

| Archivo | Cambio | Motivo |
|---|---|---|
| `composer.json`, `composer.lock` | restricciones de la sección B | Laravel 13 + PHP 8.5 |
| `bootstrap/providers.php`, `config/app.php` | proveedor y alias de Debugbar → `Fruitcake\LaravelDebugbar\…` | debugbar 4 |
| `config/database.php` | `Pdo\Mysql::ATTR_SSL_CA` en PHP ≥ 8.5 (mismo valor) | constante obsoleta en 8.5 |
| 6 controladores (`AnalyticsDashboard`, `CorreoAdmin`, `Marcajes`, `Search`, `TicketConversion`, `Votaciones`) | 13 líneas `curl_close($curl);` eliminadas | obsoleta en 8.5; no hace nada desde 8.0 |
| `app/DataTables/DocumentGenratorDataTable.php` | `url('document/status', id)` en lugar de `route('document.status', id)` | Laravel 12+: con nombres repetidos `route()` devolvía el GET y el interruptor (POST) daría 405 (R2) |
| `app/Exports/` (5 clases) | tipos de retorno `collection(): Enumerable` y `styles(): array` | interfaces tipadas de Excel 4 |
| `tests/Unit/Wallet/ApplePassServiceTest.php` | `imagedestroy()` eliminada | obsoleta en 8.5 |
| `.env.example` | bloque de claves Oracle vacías | plantilla de producción, sin valores |
| `config/niceartisan.php` (nuevo) | consola solo para Admin con 2FA | seguridad F1 (autorizado) |
| `config/installer.php` | `updaterEnabled => 'false'` | seguridad F2 (autorizado) |
| `resources/views/vendor/telescope/layout.blade.php` | `Telescope::scriptVariables()` en lugar de la variable inexistente | `/telescope` daba 500 (previo; autorizado) |
| `docs/migracion-laravel13/*` | documentación | — |

Efecto colateral: `php artisan view:clear` borró 15 vistas compiladas que estaban **versionadas por error** en `storage/framework/views`. Son caché y se regeneran solas. Se recomienda no incluir ese borrado en el commit de la migración y, aparte, sacarlas de Git.

## D. Base de datos

- Sin migraciones nuevas, sin cambios de esquema, sin cambios de datos. No se ejecutó ningún comando destructivo.
- MySQL/MariaDB (local): la app arranca contra `appnews2` y las páginas responden.
- Oracle (producción), cambios del driver yajra 13 que hay que validar en pruebas:
  - **R1**: con `DB_SERVER_VERSION=19c`, la paginación, `take()` y `first()` pasan del envoltorio `ROWNUM` a `OFFSET … FETCH NEXT`. SQL generado y verificado:
    - antes: `select t2.* from (select rownum AS "rn", t1.* from (…) t1) t2 where t2."rn" between 31 and 45`
    - ahora: `select /*+ FIRST_ROWS(15) */ * from … order by "ID" asc offset 30 rows fetch next 15 rows only`
    Con `ORDER BY` son equivalentes. Oracle 19c soporta FETCH.
  - **R6**: el envoltorio antiguo añadía una columna `rn` a cada fila de toda consulta con límite. yajra 13 la elimina siempre, también con `server_version` < 12c (`OracleProcessor::processSelect`). No hay forma de conservarla con configuración. Impacto en la API: ver sección E.
- Problemas previos de SQL por motor (MONTH, FIND_IN_SET, TRUNC/TO_DATE, `tickets.status`): ver auditoría, sección 6. No se corrigieron.

## E. API

- Mismas 141 rutas `api/*` (v1 y v2): URI, nombres, middleware y limitadores sin cambios. `bootstrap/app.php` (contratos de error 400/404/429/500/502) sin cambios.
- Estructura JSON de la paginación idéntica en L11 y L13 (`current_page, data, …, total`).
- Pruebas de API móvil, SOAP y Wallet: todas aprueban, igual que antes.
- `Route::any` acepta además el verbo HTTP `QUERY` (Laravel 13). Solo afecta a 5 rutas web; ninguna de la API.
- **R6, diferencia de contrato solo en Oracle**: `GET …/noticias` (`Blog::latest()->take(10)`) y la lista paginada de RCM (`RcmController`, `paginate()`) devuelven hoy en producción un campo `"rn"` en cada elemento, artefacto del driver Oracle que en MySQL nunca existió. Con yajra 13 ese campo deja de aparecer. **Decisión (2026-12-15): se acepta y se avisa.** El equipo de la app móvil debe confirmar que no lee `rn`.

## F. Seguridad

Problemas **anteriores a la migración** encontrados al validar. También afectan a producción si su configuración es la del repositorio. Se corrigieron con autorización (2026-12-15):

| # | Problema | Riesgo | Corrección aplicada |
|---|---|---|---|
| F1 | Consola Nice Artisan **sin autenticación**. Antes `/rnp_artisan` con solo `web` (el middleware `nice_artisan` está comentado en `config/commands.php`), con `db:wipe`, `migrate:fresh` y `env:decrypt` en la lista blanca. Con la v2, `/niceartisan` sin lista blanca: todos los comandos. Apache escucha en todas las interfaces. | Crítico | nuevo `config/niceartisan.php`: `middleware => ['auth', '2fa', 'role:Admin']`. Comprobado: sin sesión → `/login`. Solo administradores con 2FA. |
| F2 | Actualizador del instalador público: con `config/installer.php` `updaterEnabled => 'true'`, `GET /update/database` (sin autenticación) ejecuta `migrate --force` y `db:seed --force`. | Crítico | `updaterEnabled => 'false'`. Comprobado: `/update` → 404. |
| F3 | 18 avisos en paquetes no actualizados. | Medio/alto | actualización dentro de la misma versión mayor (ver abajo) |

F3, detalle: se actualizaron `aws/aws-sdk-php`, `laminas/laminas-diactoros`, `laravel/pint` (dev), `lcobucci/jwt`, `mtdowling/jmespath.php` (crítico), `paragonie/sodium_compat`, `setasign/fpdi`, `symfony/filesystem` (fijado en 7.4.x; sin restricción saltaba a 8.2) y `symfony/http-client`. **No se actualizó `tecnickcom/tcpdf`**: todas las versiones 6.x están afectadas (SSRF al cargar recursos remotos) y la corrección solo existe en la 7.x, un salto de versión mayor que `composer.json` (`^6.7`) no permite. Queda como tarea aparte.

Sin cambios de comportamiento de seguridad por la migración: CSRF (`PreventRequestForgery` solo añade una vía de aceptación por `Sec-Fetch-Site`; se respeta la lista `except`), sesiones (`serialization` = `php`), caché (`serializable_classes` = `null`), puerta `viewTelescope` y visor de logs con autenticación (redirigen a `/login`). Debugbar solo con `APP_DEBUG=true` (en producción debe ser `false`).

Otros problemas previos (sin cambios): 4 controladores de `PaymentGateway/` con espacio de nombres que no coincide con su carpeta (sus rutas fallarían), `TrustProxies` extiende un paquete no instalado (no se usa), `route:list` falla por las rutas de Chatify, archivos de copia en `app/` (`RcmsDataTable copy.php`, `ApiKeyControllerbk.php`) y `app/Models/maeplantilla.php` (en Linux, sensible a mayúsculas, la clase `MaePlantilla` no se encontraría).

## G. Pruebas ejecutadas

| Comprobación | Resultado |
|---|---|
| `composer validate` | válido, sin advertencias |
| `composer check-platform-reqs --no-dev` | todo OK salvo `ext-oci8` (no existe en Windows; obligatorio en producción) |
| `php artisan about` | Laravel 13.47.0, PHP 8.5.13, sin advertencias |
| `config:clear`, `route:clear`, `view:clear` | OK |
| `route:list` | falla igual que antes (Chatify). Volcado propio: 875 rutas, comparadas una a una con la línea base |
| Carga de las 382 clases de `app/` y `Modules/` | 377 OK; 5 fallos previos (sección F) |
| `phpunit` (SQLite en memoria, sin tocar `appnews2`) | 94 pruebas, 78 OK, 15 errores y 1 fallo previos; 0 obsoletos |
| Exportaciones Excel 4 reales (datos ficticios) | OK; un DNI de 13 dígitos se mantiene como texto |
| SQL Oracle generado (sin conexión) | verificado (R1) |
| Apache local | `/up` 200, `/login` 200, API v2 sin clave → 401 `{"codigo":"NO_AUTORIZADO",…}`, Telescope, log viewer y `/niceartisan` → `/login`, `/update` → 404 |
| Tras los parches de seguridad (F3) | todas las comprobaciones anteriores repetidas con el mismo resultado |
| Navegador real (Chrome, sesión Admin) | 36 páginas del menú: 34 responden 200; las tablas (DataTables 13) devuelven su JSON; panel, tickets, RCM, usuarios y ajustes se ven bien y sin errores de JavaScript propios. Los 2 fallos son previos (ver abajo). |

Hallazgos de la revisión en navegador. Todos son **anteriores a la migración** (vistas, JS y base local sin cambios en la rama) y no se corrigieron:

- `/registros-nna` → 500 en MySQL (`TRUNC`/`TO_DATE` de Oracle; ya en la auditoría).
- `/telescope` → 500: la vista publicada `resources/views/vendor/telescope/layout.blade.php` usa `$telescopeScriptVariables`, que ningún controlador de Telescope 5 entrega (venía de una plantilla para Telescope 4). Ya fallaba con 5.16.1. **Corregido** (autorizado): la vista toma esos valores de `Telescope::scriptVariables()`. **Decisión: Telescope queda desactivado y no se usará.** En local ya lo está (`TELESCOPE_ENABLED=false`); la página del menú abre, pero sin datos.
- `/testimonial` y `/faqs`: la tabla de datos falla porque `testimonials` y `faqs` no existen en `appnews2`.
- Panel de tickets: error de ApexCharts porque el gráfico `#categoryPie` no tiene contenedor en la vista.
- Con `rnp` en minúsculas, `/login` da 404: Apache entrega `SCRIPT_NAME` con la caja real de la carpeta (`/RNP/`), y Symfony (7.4 y 8.2) compara la URL base distinguiendo mayúsculas. La URL correcta es `/RNP/RNP_AppBackOffice`.
- Con peticiones simultáneas, algunas fallan con `No application encryption key`: Apache multihilo + PHP TS en Windows no garantiza que `.env` se lea bien bajo concurrencia. Solo afecta a XAMPP local; en Oracle Linux con PHP-FPM (procesos) no ocurre. Si molesta en local: `php artisan config:cache`.
- Tablas vacías muestran "No data available in table" en inglés (`emptyTable`/`infoEmpty` no traducidos).
| Pendiente (servidor de pruebas Oracle) | lista de validación funcional en `03-DESPLIEGUE.md` §3 |

## H. Despliegue y reversión

Procedimiento completo para Oracle Linux 9 (PHP 8.5 de Remi, OCI8 3.4.x + Instant Client 23, SELinux, despliegue en un directorio nuevo con enlace simbólico y reversión) en [03-DESPLIEGUE.md](03-DESPLIEGUE.md).

Antes de producción:

1. Confirmar R6 con el equipo de la app móvil.
2. Validar en un Oracle 19c de pruebas.
3. Revisar el `APP_ENV` de producción: cambiarlo a `production` activa un correo en `EmpleadosController` (ver `03-DESPLIEGUE.md` §1).
