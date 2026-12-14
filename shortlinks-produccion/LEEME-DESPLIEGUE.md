# Despliegue a producción: módulo ShortLinks y protección de archivos

Fecha del paquete: 2026-10-27. Nada de esto está commiteado en git.

## Resumen
- **Módulo nuevo `Modules/ShortLinks`** (nwidart/laravel-modules v12.0.5): enlaces cortos, códigos QR estáticos y dinámicos, canales, panel y estadísticas, con un diseño similar a ceyss.link.
- **URLs públicas:** `https://links.rnp.hn/{alias}`. La raíz de `links.rnp.hn` muestra la página animada; `/s/{alias}` funciona en cualquier host.
- **Seguridad:** el `.htaccess` raíz bloquea con 403 `.git`, logs, sesiones, `vendor/`, código, credenciales en `storage/app` (Wallet, Google), `composer.*` y los scripts de diagnóstico (`info.php`, `ip.php`, `test_oci.php`).
- **Menú lateral:** quedó más compacto en todo el panel e incluye el menú del módulo.
- **Base de datos:** las migraciones son compatibles con MySQL y Oracle (yajra/laravel-oci8).

## Contenido del ZIP
- `proyecto/`: copiar su contenido sobre la raíz de la aplicación, respetando las rutas.
- `parches/`: los cambios de los 4 archivos modificados, en formato diff. Si producción tiene versiones propias de esos archivos, aplique estos cambios a mano en lugar de reemplazarlos.
- `opcional-sin-internet/vendor/`: los dos paquetes nuevos de Composer, solo si el servidor no puede descargarlos.
## Base de datos: tablas y campos nuevos (migraciones de Laravel)
La base de datos se crea con las 4 migraciones de Laravel del módulo, en `proyecto/Modules/ShortLinks/database/migrations/`:
- `2026_10_26_000001_create_shortlink_channels_table.php`
- `2026_10_26_000002_create_shortlink_links_table.php`
- `2026_10_26_000003_create_shortlink_qrs_table.php`
- `2026_10_26_000004_create_shortlink_clicks_table.php`

El módulo registra solo esa carpeta, así que `php artisan migrate` las encuentra sin indicar ruta. Son compatibles con MySQL y con Oracle (yajra/laravel-oci8).

Solo se crean tablas nuevas; no se modifica ninguna tabla existente.

| Tabla | Para qué | Campos |
|---|---|---|
| `shortlink_channels` | Canales | id, user_id, name, description, color, starred, created_at, updated_at |
| `shortlink_links` | Enlaces cortos (también los de QR dinámicos) | id, user_id, channel_id (FK, SET NULL), alias (único), url, url_ios, url_android, title, description, access_password (hash), expires_at, click_limit, expiration_url, clicks, archived, created_at, updated_at |
| `shortlink_qrs` | Códigos QR | id, user_id, channel_id (FK, SET NULL), link_id (FK, CASCADE), name, type, data (JSON/CLOB), design (JSON/CLOB), created_at, updated_at |
| `shortlink_clicks` | Visitas y escaneos | id, link_id (FK, CASCADE), ip_hash (HMAC, nunca la IP), country_code, country, city, os, browser, device, language, referrer, created_at |

Además, en tablas existentes se insertan 5 filas en `permissions`, sus 5 asignaciones en `role_has_permissions` para el rol Admin y 1 fila en `modules`.

**Pruebas hechas:** en una base MySQL limpia, `artisan migrate` creó las 4 tablas con todos sus campos, `migrate:rollback` las quitó y un nuevo `migrate` las volvió a crear sin errores. En Oracle se revisó el SQL que generaría el driver (nombres de 30 caracteres o menos, sin palabras reservadas ni identificadores entre comillas), pero no se ejecutó en un servidor Oracle; conviene correrlas primero en un ambiente de pruebas.

## Archivos modificados (4)
- `.htaccess`: bloque "Archivos internos" con reglas 403 y `<FilesMatch>` para los scripts de diagnóstico. No toca la regla `HTTP_AUTHORIZATION` de la API móvil.
- `composer.json`: agrega `nwidart/laravel-modules ^12.0`, `merge-plugin` (incluye `Modules/*/composer.json`) y permiso para `wikimedia/composer-merge-plugin`.
- `composer.lock`: agrega `nwidart/laravel-modules` v12.0.5 y `wikimedia/composer-merge-plugin` v2.1.0.
- `resources/views/layouts/sidebar.blade.php`: estilos del menú compacto y `@include('shortlinks::sidebar')` cuando el usuario tiene `manage-shortlinks`.

## Archivos nuevos (50)
- `Modules/.htaccess`: bloquea el acceso directo a esa carpeta.
- `Modules/ShortLinks/**`: el módulo completo (controladores, modelos, migraciones, seeder, vistas, rutas, config y un test).
- `config/modules.php`: configuración de nwidart.
- `modules_statuses.json`: deja el módulo ShortLinks activado.

## Pasos
1. Respaldar la base de datos y los archivos de producción, sobre todo `.htaccess`, `composer.json`, `composer.lock` y `resources/views/layouts/sidebar.blade.php`.
2. Copiar el contenido de `proyecto/` sobre la raíz de la aplicación.
3. Instalar las dependencias:
   ```
   composer install --no-dev --optimize-autoloader
   ```
   - Puede tardar varios minutos regenerando el autoload.
   - Si el servidor no tiene internet, copie `opcional-sin-internet/vendor/*` dentro de `vendor/` y luego ejecute `composer dump-autoload -o`.
4. Crear las tablas y campos nuevos con las migraciones de Laravel. Antes, revise qué queda pendiente:
   ```
   php artisan migrate:status
   ```
   Para correr solo las migraciones de ShortLinks:
   ```
   php artisan migrate --path=Modules/ShortLinks/database/migrations --force
   ```
   Si quiere correr también cualquier otra migración pendiente de la aplicación, use `php artisan migrate --force`, que ya incluye las del módulo.
5. Crear los permisos `manage|create|edit|delete|export-shortlinks` y asignarlos al rol Admin (seeder del módulo):
   ```
   php artisan module:seed ShortLinks --force
   ```
   Para otros roles, asígnelos desde Roles en el panel.

Para deshacer la base de datos del módulo (borra las tablas y sus datos):
```
php artisan migrate:rollback --path=Modules/ShortLinks/database/migrations --force
```
6. Limpiar las cachés (y volver a cachear si producción usa `config:cache` / `route:cache`):
   ```
   php artisan optimize:clear
   ```
7. Infraestructura del subdominio:
   - DNS de `links.rnp.hn` hacia este servidor.
   - Un vhost para `links.rnp.hn` que sirva esta misma aplicación.
   - Certificado HTTPS.
   - Si producción corre en IIS, aplique reglas equivalentes a las del `.htaccess`.
8. Opcional en `.env`:
   - `SHORTLINKS_URL=https://links.rnp.hn`: ya es el valor por defecto; no hace falta ponerlo.
   - `SHORTLINKS_GEOLOCATION=false`: no enviar la IP de cada visitante a ip-api.com para obtener país y ciudad (el valor por defecto es `true`).

## Cómo probar
1. Entrar al panel: "Enlaces Cortos" debe aparecer en el menú lateral (Panel, Códigos QR, Estadísticas, Canales y Gestión de enlaces).
2. Crear un canal y crear un enlace con alias, por ejemplo `prueba-rnp`.
3. Abrir `https://links.rnp.hn/prueba-rnp`: debe redirigir al destino, y el contador debe subir en Panel y Estadísticas.
4. Abrir `https://links.rnp.hn/`: debe mostrar la página animada, no el login.
5. Crear un QR dinámico de tipo "Aplicación":
   - Desde un iPhone debe ir a App Store y desde Android a Google Play.
   - Escanéelo con un teléfono antes de imprimirlo.
6. Seguridad: estas rutas deben responder 403:
   - `https://<dominio>/.git/config`
   - `/composer.lock`
   - `/storage/logs/laravel.log`
   - `/vendor/autoload.php`
   - `/info.php`
7. Seguridad: el login, el CSS y el JS, los logos (`storage/app/app-logo/...`) y la API móvil deben seguir funcionando.

## Riesgos
- **`.htaccess` y `sidebar.blade.php`:** si producción tiene cambios propios en esos archivos, reemplazarlos los perdería. Compare antes con `parches/`.
- **Si producción sirve desde `public/` o usa IIS:** el `.htaccess` raíz no aplica. El módulo funciona igual, pero la protección de archivos hay que hacerla en el servidor.
- **Geolocalización:** con `SHORTLINKS_GEOLOCATION=true`, la IP del visitante se envía a un servicio externo (ip-api, por HTTP). La IP no se guarda en la base de datos, solo un HMAC.
- **Pendiente, no incluido:** las carpetas privadas de `storage/app` (`tickets`, `Contratos`, `candidatos`, `ArchivosInhabilitados`, `form-values`, `booking-values`, `transfer-slip`, `form_video`) siguen siendo accesibles sin login. Requieren la "Fase 2" (descarga autenticada) y coordinarse con la app móvil para `tickets`.
- **Pendiente, no incluido:** el repositorio git contiene copias del `.env` de producción en `archivos/data/.history_*`. Como `.git` era descargable, conviene rotar esas credenciales.

## Checklist
- [ ] Respaldo de la base de datos y de los archivos
- [ ] Archivos de `proyecto/` copiados, o fusionados con `parches/`
- [ ] `composer install --no-dev -o` sin errores
- [ ] Migraciones del módulo ejecutadas
- [ ] `module:seed ShortLinks` ejecutado y permisos asignados a los roles que corresponda
- [ ] `optimize:clear` (y recachear si aplica)
- [ ] DNS, vhost y HTTPS de `links.rnp.hn`
- [ ] Decidir `SHORTLINKS_GEOLOCATION`
- [ ] Pruebas de la sección "Cómo probar"
