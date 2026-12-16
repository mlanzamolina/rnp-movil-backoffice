# Migración a Laravel 13 + PHP 8.5: entornos, despliegue y reversión

Este procedimiento no ejecuta migraciones ni modifica la base Oracle: la actualización **no agrega migraciones ni cambia el esquema**.

## 1. Entornos

| | Local | Producción |
|---|---|---|
| `APP_ENV` | `local` | `live` (valor actual de producción y pruebas: **no cambiarlo**, ver abajo) |
| `APP_DEBUG` | `true` | `false` |
| `DB_CONNECTION` | `mysql` (MariaDB 10.3+; local 10.11) | `oracle` (Oracle 19c vía OCI8) |
| `DB_SERVER_VERSION` | — | `19c` (no cambiar: define la sintaxis de paginación, ver riesgo R1) |
| Composer | `composer install --ignore-platform-req=ext-oci8` (Windows sin OCI8) | Los servidores no tienen internet: `vendor/` se arma fuera (`composer install --no-dev --optimize-autoloader` sobre el árbol de producción) y se lleva al servidor |

Telescope no se usa: el `.env` de cada entorno debe tener `TELESCOPE_ENABLED=false`. Si la clave falta, `config/telescope.php` lo deja **activo** por defecto.

La plantilla `.env.example` ya incluye las claves Oracle (`DB_HOST2`, `DB_PORT2`, `DB_SERVICE_NAME`, `DB_DATABASE2`, `DB_USERNAME2`, `DB_PASSWORD2`, `DB_SERVER_VERSION` y el bloque `…3`), todas vacías. Los valores reales solo van en el `.env` del servidor. **No se reemplaza el `.env` de producción**; solo se revisan esas claves.

### Comportamiento que depende de `APP_ENV` (decidir antes de cambiar el valor)

El `.env` local actual usa `APP_ENV=live`. Antes de cambiar `APP_ENV` en cualquier entorno, comprobar estos dos efectos:

| Código | `production` | `local` | otro valor (p. ej. `live`) |
|---|---|---|---|
| `EmpleadosController.php:145,210`: al crear o editar un empleado con permiso `manage-marcarsinhuella` y `marcajeh = 0` | redirige a `enviarCorreo` (envía un correo) | no envía | no envía |
| `TelescopeServiceProvider`: qué se registra | solo excepciones, peticiones y trabajos fallidos, tareas programadas | **todo**, y sin ocultar `_token` ni cookies | igual que `production` |

Si producción hoy no usa `APP_ENV=production`, cambiarlo activa el envío de ese correo. Es una regla de negocio, así que se confirma con el responsable antes de cambiar el valor.

## 2. Servidor Oracle Linux 9

> **Estado al 16-12-2026:** `actualizar_php_85.sh` se ejecutó con éxito y el servidor quedó en PHP 8.5, así que los repositorios de Remi sí se alcanzan desde ahí. Los servidores no llegan a Packagist ni a GitHub: `composer install` no se corre en el servidor; `vendor/` se arma fuera y se lleva.

### 2.1 PHP 8.5

**Servidor que ya tiene PHP 8.3 con OCI8:** usar [`Instalaciones_sh/actualizar_php_85.sh`](../../Instalaciones_sh/actualizar_php_85.sh). Primero se ejecuta con `--check`, que no cambia nada. El script conserva el Instant Client que ya usa OCI8, respalda la configuración, prueba la conexión antes y después y trae `--rollback`. Va **antes** del despliegue de Laravel 13, porque su `composer.lock` exige PHP >= 8.4.1 (Symfony 8). Los pasos manuales de abajo son para un servidor nuevo.

Oracle Linux 9 AppStream no trae PHP 8.5. Se usa el repositorio Remi (módulo `php:remi-8.5`):

```bash
sudo dnf install -y oracle-epel-release-el9
sudo dnf install -y https://rpms.remirepo.net/enterprise/remi-release-9.rpm
sudo dnf module list php            # confirmar que existe remi-8.5
sudo dnf module reset -y php
sudo dnf module enable -y php:remi-8.5
sudo dnf install -y php php-cli php-fpm php-common php-mbstring php-xml php-gd php-zip \
    php-intl php-soap php-sodium php-bcmath php-pdo php-mysqlnd php-opcache php-process
php -v                               # 8.5.x
```

Extensiones exigidas por `composer.lock`: ctype, curl, dom, fileinfo, filter, gd, hash, iconv, json, libxml, mbstring, **oci8**, openssl, pcre, pdo, session, simplexml, sodium, tokenizer, xml, xmlreader, xmlwriter, zip, zlib. Comprobación: `composer check-platform-reqs --no-dev` no debe mostrar fallos.

### 2.2 OCI8 + Oracle Instant Client

`yajra/laravel-oci8` 13 exige `ext-oci8 >= 3.0.1`. OCI8 3.4.1 está probado con PHP 8.5.

```bash
sudo dnf install -y oracle-instantclient-release-23ai-el9
sudo dnf install -y oracle-instantclient-basic
sudo dnf install -y php-oci8          # paquete Remi del mismo módulo; enlaza con libclntsh.so.23.1
php -m | grep -i oci8
php -r 'echo phpversion("oci8"), PHP_EOL;'   # >= 3.0.1
```

Si `php-oci8` no está disponible para el módulo, se compila OCI8 3.4.1 con PIE o PECL contra el Instant Client instalado (`oracle-instantclient-devel`).

### 2.3 SELinux y permisos

```bash
getsebool -a | grep httpd_can_network   # ver lo que ya está activo
sudo setsebool -P httpd_can_network_connect_db 1   # Apache/PHP-FPM → Oracle (1521)
sudo setsebool -P httpd_can_network_connect 1      # cURL a servicios SOAP/HTTP externos (si ya se usa hoy)
sudo chown -R apache:apache storage bootstrap/cache
sudo semanage fcontext -a -t httpd_sys_rw_content_t "/ruta/app(/.*)?/(storage|bootstrap/cache)(/.*)?"
sudo restorecon -Rv /ruta/app
```

## 3. Despliegue (primero en el servidor de pruebas, luego en producción)

Se despliega en un **directorio nuevo** por versión y se cambia un enlace simbólico. Así la versión anterior queda intacta para la reversión.

```bash
# 0. Respaldo: código, vendor y .env actuales (la base de datos no se toca)
sudo cp -a /var/www/rnp /var/www/rnp-respaldo-$(date +%F)

# 1. Código nuevo en un directorio aparte
git clone --branch upgrade/laravel-13-php-85 <repo> /var/www/releases/rnp-l13
cd /var/www/releases/rnp-l13
cp /var/www/rnp/.env .env               # mismo .env de producción, sin reemplazarlo por otro
cp -a /var/www/rnp/storage/app/. storage/app/   # archivos subidos, si viven en storage

# 2. Dependencias
composer install --no-dev --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev

# 3. Validación antes de publicar
php artisan about
php artisan optimize:clear
php artisan tinker --execute="DB::connection()->getPdo(); echo DB::connection()->getDriverName();"   # oracle

# 4. Publicar
php artisan down
sudo ln -sfn /var/www/releases/rnp-l13 /var/www/rnp
sudo systemctl reload php-fpm httpd
php artisan up
```

No se ejecuta `php artisan migrate`, `migrate:fresh`, `migrate:refresh` ni `db:wipe`. Las cachés (`config:cache`, `route:cache`, `view:cache`) siguen la misma política que hoy en producción.

### Validación funcional mínima (servidor de pruebas con Oracle)

1. `GET /up` → 200.
2. Inicio de sesión, 2FA y cambio de contraseña.
3. Listados con paginación y DataTables (riesgo R1: ahora `OFFSET … FETCH NEXT` en vez de `ROWNUM`): empleados, marcajes, traslados, tickets, contratos, notarios. Comparar el número de filas y el orden con la versión anterior.
4. Pantallas con `first()` sobre Oracle (detalle de registros).
5. API v1 y v2 con una API key de pruebas: mismos campos, tipos y códigos HTTP (`obtenerArbolGenealogico`, `validaciondni`, certificados).
6. Exportaciones Excel (Excel 4 / PhpSpreadsheet 5): reporte de ventas, tickets, traslados, registros NNA, atención ciudadana.
7. Interruptor de estado de documentos (`document/status/{id}`, riesgo R2).
8. Correos y trabajos en cola (`queue:work`), tarea programada `MovilAlertas`.
9. Seguridad: `/niceartisan` sin sesión → `/login` (la consola pasó de `/rnp_artisan` a `/niceartisan`, solo Admin con 2FA). `/update` → 404 (actualizador desactivado).

## 4. Reversión

```bash
php artisan down
sudo ln -sfn /var/www/rnp-respaldo-AAAA-MM-DD /var/www/rnp   # o el release anterior
sudo systemctl reload php-fpm httpd
php artisan up
```

- La versión anterior (Laravel 11) también arranca con PHP 8.5 (línea base de la Fase 1). Si se volvió a una versión de PHP anterior, volver a habilitar su módulo (`dnf module reset php && dnf module enable php:<versión>`).
- En Git, la versión anterior es la etiqueta `respaldo/pre-laravel-13` (commit `34bcff5`).
- La base de datos no necesita reversión: no hubo cambios de esquema ni de datos.
