#!/bin/bash
# =============================================================================
# Actualiza PHP 8.3 -> 8.5 en Oracle Linux 8/9 (repositorio Remi) CONSERVANDO la
# librería de Oracle que ya usa OCI8 (el Oracle Instant Client instalado).
#
#  1. Detecta el OCI8 actual: si viene de un paquete o se compiló a mano, y qué
#     Instant Client usa (carpeta y versión de libclntsh).
#  2. Prueba la conexión de la app a la base (select 1 from dual, solo lectura).
#  3. Respalda paquetes PHP, configuración (/etc/php*, php-fpm, httpd) y oci8.so.
#  4. Cambia el módulo php a remi-8.5 conservando las extensiones instaladas.
#  5. Instala OCI8 para PHP 8.5 contra el MISMO Instant Client:
#       - paquete de Remi, si el Instant Client es RPM y el paquete pide esa misma versión;
#       - si no, compila OCI8 (PECL) contra la carpeta actual del Instant Client.
#  6. Verifica PHP, extensiones, versión del cliente Oracle, php-fpm y Apache, y repite
#     la prueba de conexión; si no responde igual, deja la app en mantenimiento.
#  No toca la base de datos, el código, el .env, tnsnames.ora ni ld.so.conf.
#
# Uso (como root):
#   ./actualizar_php_85.sh --check [RUTA_APP]       revisa y muestra qué haría; no cambia nada
#   ./actualizar_php_85.sh [RUTA_APP]               actualiza (pide confirmación). Por defecto /var/www/AppRNP
#   ./actualizar_php_85.sh --rollback DIR_RESPALDO  vuelve a PHP 8.3 con el respaldo que dejó este script
# Variables opcionales:
#   IC_DIR=/ruta/instantclient   si no se detecta la carpeta del Instant Client
#   OCI8_MODO=rpm|compilar       forzar cómo se instala OCI8
#   OCI8_VER=3.4.1               versión de OCI8 a compilar (3.4.1 está probada con PHP 8.5)
#
# Orden: este script va ANTES de desplegar Laravel 13, en la misma ventana de
# mantenimiento, porque el composer.lock de Laravel 13 exige PHP >= 8.4.1
# (docs/migracion-laravel13/03-DESPLIEGUE.md).
# =============================================================================
set -Eeuo pipefail

DESTINO="remi-8.5"
OCI8_VER="${OCI8_VER:-3.4.1}"
APP_DIR="/var/www/AppRNP"
MODO="actualizar"
RESPALDO=""
EN_CURSO=0
APP_OK=0
EXTS_APP=(php-cli php-fpm php-common php-mbstring php-xml php-gd php-zip php-intl php-soap
          php-sodium php-bcmath php-pdo php-mysqlnd php-opcache php-process)
MODS_REQ=(ctype curl dom fileinfo filter gd hash iconv json libxml mbstring oci8 openssl pcre PDO
          session SimpleXML sodium tokenizer xml xmlreader xmlwriter zip zlib)

case "${1:-}" in
    --check)    MODO="check"; APP_DIR="${2:-$APP_DIR}" ;;
    --rollback) MODO="rollback"; RESPALDO="${2:-}" ;;
    -h|--help)  sed -n '2,/^set -E/{/^#/p}' "$0"; exit 0 ;;
    "")         ;;
    *)          APP_DIR="$1" ;;
esac

info()  { echo "==> $*"; }
aviso() { echo "⚠  $*"; }
pista() {
    [ "$EN_CURSO" -eq 1 ] || return 0
    echo "   Respaldo: $RESPALDO" >&2
    echo "   Volver a PHP 8.3: $0 --rollback $RESPALDO" >&2
    if [ "$APP_OK" -eq 1 ]; then echo "   La app sigue en mantenimiento: cd $APP_DIR && php artisan up" >&2; fi
    return 0
}
fallo() { echo "❌ $*" >&2; pista; exit 1; }
trap 'echo "❌ Error en la línea $LINENO." >&2; pista' ERR

version_php() { php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || true; }
stream_php()  { { dnf module list --enabled php 2>/dev/null || true; } | awk '$1=="php" && s=="" {s=$2} END {print s}'; }
ext_dir()     { php -r 'echo ini_get("extension_dir");' 2>/dev/null; }
cliente_oci() { php -r 'if (function_exists("oci_client_version")) echo oci_client_version();' 2>/dev/null || true; }
tiene_mod()   { grep -qix "$1" <<<"$(php -m 2>/dev/null)"; }
pkg_de()      { local n; n="$(rpm -qf --qf '%{NAME}\n' "$1" 2>/dev/null)" && echo "${n%%$'\n'*}" || true; }

cambiar_modulo() {  # $1 = stream de destino (remi-8.5, remi-8.3, 8.3...)
    if grep -q switch-to <<<"$(dnf module --help 2>&1)"; then
        dnf -y module switch-to "php:$1"
    else
        dnf -y module reset php
        dnf -y module enable "php:$1"
        dnf -y distro-sync 'php*'
    fi
}

quitar_oci8_rpm() {  # sin arrastrar dependencias: el Instant Client queda instalado
    local p
    for p in php-oci8 php-pecl-oci8; do
        if rpm -q "$p" >/dev/null 2>&1; then rpm -e --nodeps "$p"; fi
    done
}

reiniciar_servicios() {
    if systemctl is-enabled --quiet php-fpm 2>/dev/null || systemctl is-active --quiet php-fpm 2>/dev/null; then
        info "Reiniciando php-fpm"; systemctl restart php-fpm
    fi
    info "Reiniciando httpd"; systemctl restart httpd
}

verificar_config() {
    if command -v php-fpm >/dev/null; then php-fpm -t; fi
    httpd -t
}

verificar_extensiones() {
    local m mods falta=()
    mods="$(php -m 2>/dev/null)"
    for m in "${MODS_REQ[@]}"; do grep -qix "$m" <<<"$mods" || falta+=("$m"); done
    [ ${#falta[@]} -eq 0 ] || fallo "Faltan extensiones PHP: ${falta[*]}"
    php -r 'exit(version_compare(phpversion("oci8") ?: "0", "3.0.1", ">=") ? 0 : 1);' \
        || fallo "OCI8 no carga o es menor que 3.0.1 (lo exige yajra/laravel-oci8 13)."
}

artisan() { (cd "$APP_DIR" && runuser -u "$APP_USER" -- env HOME=/tmp php artisan "$@"); }

prueba_bd() {  # solo lectura, con la conexión por defecto del .env; no muestra credenciales ni errores
    { artisan tinker --execute='echo DB::connection()->getDriverName(), "|", array_values((array) DB::selectOne("select 1 as ok from dual"))[0], PHP_EOL;' 2>/dev/null || true; } \
        | tail -1 | grep -E '^[a-z0-9_]+\|1$' || true
}

sdk_ok() {  # encabezados (oci.h): zip -> IC_DIR/sdk/include · rpm -> /usr/include/oracle/<ver>/client64
    [ -f "$IC_DIR/sdk/include/oci.h" ] && return 0
    local v; v="$(sed -nE 's#^/usr/lib/oracle/([^/]+)/client64/lib/?$#\1#p' <<<"$IC_DIR")"
    [ -n "$v" ] && [ -f "/usr/include/oracle/$v/client64/oci.h" ]
}

# --- Comprobaciones comunes ----------------------------------------------------
[ "$(id -u)" -eq 0 ] || fallo "Ejecute como root (sudo)."
. /etc/os-release
[ "${ID:-}" = "ol" ] || fallo "Este script es para Oracle Linux (detectado: ${ID:-?})."
EL="${VERSION_ID%%.*}"
[[ "$EL" == "8" || "$EL" == "9" ]] || fallo "Oracle Linux $VERSION_ID no soportado (se espera 8 o 9)."

# Espacio: metadatos y paquetes de dnf (/var), PHP (/usr) y el respaldo (/root)
for d in /var /usr /root; do
    libre="$(df -Pm "$d" | awk 'NR==2 {print $4}')"
    [ "$libre" -ge 2048 ] || fallo "Solo hay $libre MB libres en $(df -P "$d" | awk 'NR==2 {print $6}') (contiene $d). Se necesitan al menos 2 GB para dnf, los paquetes y el respaldo: libere espacio y vuelva a ejecutar."
done
if ! salida_dnf="$(dnf makecache 2>&1)"; then
    grep -Ei 'error|fail' <<<"$salida_dnf" | sed 's/^/   dnf: /' >&2 || true
    fallo "dnf no puede leer los repositorios (red, disco o un repositorio mal configurado). Corríjalo y vuelva a ejecutar."
fi

# --- Reversión -------------------------------------------------------------------
if [ "$MODO" = "rollback" ]; then
    { [ -n "$RESPALDO" ] && [ -f "$RESPALDO/modulo.txt" ]; } || fallo "Uso: $0 --rollback /root/respaldo-php83-AAAAMMDD-HHMMSS"
    anterior="$(cat "$RESPALDO/modulo.txt")"
    read -r -p "Escriba SI para volver al módulo php:$anterior en $(hostname): " r
    [ "$r" = "SI" ] || fallo "Cancelado."
    quitar_oci8_rpm                                   # el de 8.5; el de 8.3 vuelve con la lista de paquetes
    cambiar_modulo "$anterior"
    xargs -r dnf -y install --skip-broken < "$RESPALDO/paquetes.txt"   # omite paquetes que ya no ofrezca el repositorio
    tar -xzf "$RESPALDO/config.tgz" -C /
    if [ "$(cat "$RESPALDO/oci8/origen.txt")" = "manual" ]; then
        cp -a "$RESPALDO/oci8/oci8.so" "$(ext_dir)/oci8.so"   # el oci8.so compilado para 8.3
    fi
    [ "$(version_php)" = "${anterior##*-}" ] || fallo "PHP quedó en $(version_php); se esperaba ${anterior##*-}."
    tiene_mod oci8 || fallo "OCI8 no carga después de revertir; revise $RESPALDO/oci8."
    verificar_config
    reiniciar_servicios
    info "✅ Reversión completada: PHP $(php -r 'echo PHP_VERSION;') · cliente Oracle $(cliente_oci)"
    exit 0
fi

# --- Estado actual -------------------------------------------------------------------
actual="$(version_php)"
stream="$(stream_php)"
[ "$actual" = "8.3" ] || fallo "Se esperaba PHP 8.3 (hay '${actual:-ninguno}')."
if [ -z "$stream" ]; then   # mostrar de dónde viene PHP en lugar de solo fallar
    php_bin="$(readlink -f "$(command -v php)")"
    php_pkg="$(pkg_de "$php_bin")"
    echo "   php: $php_bin · paquete: ${php_pkg:-ninguno}" >&2
    { dnf module list php 2>&1 || true; } | grep -Ei '^php |error|fail' | sed 's/^/   dnf: /' >&2 || true
    fallo "PHP $actual no está instalado como módulo de dnf; este script no cubre ese caso (datos arriba)."
fi
tiene_mod oci8 || fallo "OCI8 no carga en PHP 8.3; el script parte de una instalación que ya funciona."

OCI8_SO="$(ext_dir)/oci8.so"
[ -f "$OCI8_SO" ] || fallo "No se encontró $OCI8_SO."
OCI8_ANTES="$(php -r 'echo phpversion("oci8");')"
OCI8_PKG="$(pkg_de "$OCI8_SO")"
CLIENTE_ANTES="$(cliente_oci)"
IC_MAJOR="${CLIENTE_ANTES%%.*}"
[ -n "$IC_MAJOR" ] || fallo "No se pudo leer la versión del cliente Oracle (oci_client_version)."
LIBCLNTSH="$(ldd "$OCI8_SO" | awk '/libclntsh/ && $3 ~ /^\// && f=="" {f=$3} END {print f}')"
LIB_REAL=""
[ -z "$LIBCLNTSH" ] || LIB_REAL="$(readlink -f "$LIBCLNTSH")"
if [ -z "${IC_DIR:-}" ]; then
    [ -n "$LIB_REAL" ] || fallo "No se pudo ver qué Instant Client usa $OCI8_SO. Indíquelo así: IC_DIR=/ruta/del/instantclient $0 $*"
    IC_DIR="$(dirname "$LIB_REAL")"
fi
[ -d "$IC_DIR" ] || fallo "No existe la carpeta del Instant Client: $IC_DIR"
PKG_IC="$(pkg_de "${LIB_REAL:-$IC_DIR/libclntsh.so.$IC_MAJOR.1}")"
SDK_NVR=""   # encabezados de la MISMA versión exacta, para no arrastrar otro Instant Client
[ -z "$PKG_IC" ] || SDK_NVR="${PKG_IC/-basic/-devel}-$(rpm -q --qf '%{VERSION}-%{RELEASE}' "$PKG_IC")"
OCI8_INIS="$(grep -lE '^\s*extension\s*=\s*"?([^"]*/)?oci8(\.so)?"?\s*(;.*)?$' /etc/php.d/*.ini 2>/dev/null || true)"

echo "----------------------------------------------------------------"
echo " Oracle Linux $VERSION_ID · PHP $actual (módulo php:$stream)"
echo " OCI8 $OCI8_ANTES · ${OCI8_PKG:+paquete $OCI8_PKG}${OCI8_PKG:-compilado a mano}"
echo " Instant Client $CLIENTE_ANTES en $IC_DIR ${PKG_IC:+(paquete $PKG_IC)}"
echo " ini de OCI8: ${OCI8_INIS:-ninguno en /etc/php.d}"
echo "----------------------------------------------------------------"

# Si hubiera que compilar OCI8 hacen falta los encabezados: se exige antes de tocar nada.
if [ "${OCI8_MODO:-}" != "rpm" ] && ! sdk_ok; then
    if [ -n "$SDK_NVR" ] && dnf -q list "$SDK_NVR" >/dev/null 2>&1; then
        aviso "Si hace falta compilar OCI8 se instalará $SDK_NVR (encabezados del mismo Instant Client)."
    else
        fallo "Faltan los encabezados (oci.h) del Instant Client $CLIENTE_ANTES. Descargue el 'Instant Client SDK' de esa MISMA versión y descomprímalo sobre $IC_DIR (debe quedar $IC_DIR/sdk/include/oci.h); o ejecute con OCI8_MODO=rpm si el paquete de Remi le sirve."
    fi
fi

APP_USER=""
[ ! -f "$APP_DIR/artisan" ] || APP_USER="$(stat -c %U "$APP_DIR/storage")"   # usuario dueño de storage (apache)
BD_ANTES=""
if [ -n "$APP_USER" ]; then
    BD_ANTES="$(prueba_bd)"
    info "Prueba de conexión de la app (select 1 from dual): ${BD_ANTES:-FALLÓ}"
    [ -n "$BD_ANTES" ] || aviso "La prueba ya falla con PHP 8.3: al final no habrá con qué comparar."
else
    aviso "No hay app Laravel en $APP_DIR: no se pondrá en mantenimiento ni se probará la conexión."
fi

if [ "$MODO" = "check" ]; then
    for r in "oracle-epel-release-el$EL" remi-release; do
        if rpm -q "$r" >/dev/null 2>&1; then echo "  ✔ $r"; else echo "  ✘ $r (se instalaría)"; fi
    done
    if rpm -q remi-release >/dev/null 2>&1; then
        info "Transacción que haría dnf al cambiar el módulo (se cancela sola; OCI8 se trata aparte):"
        dnf --assumeno module switch-to "php:$DESTINO" || true
    else
        aviso "Sin el repositorio Remi no se puede simular la transacción."
    fi
    info "OCI8 para 8.5: paquete de Remi solo si pide libclntsh.so.$IC_MAJOR y el Instant Client es RPM; si no, se compila OCI8 $OCI8_VER contra $IC_DIR."
    exit 0
fi

# --- Actualización -----------------------------------------------------------------
read -r -p "Escriba SI para actualizar PHP $actual -> 8.5 en $(hostname): " r
[ "$r" = "SI" ] || fallo "Cancelado."

RESPALDO="/root/respaldo-php83-$(date +%Y%m%d-%H%M%S)"
EN_CURSO=1
info "Respaldando en $RESPALDO"
mkdir -p "$RESPALDO/oci8"
echo "$stream" > "$RESPALDO/modulo.txt"
rpm -qa --qf '%{NAME}\n' 'php*' | sort -u > "$RESPALDO/paquetes.txt"
rpm -qa 'php*' | sort > "$RESPALDO/paquetes-versiones.txt"
php -m > "$RESPALDO/php-m-antes.txt" 2>/dev/null
cp -a "$OCI8_SO" "$RESPALDO/oci8/"
echo "${OCI8_PKG:-manual}" > "$RESPALDO/oci8/origen.txt"
printf '%s\n' $OCI8_INIS > "$RESPALDO/oci8/inis.txt"
for f in $OCI8_INIS; do cp -a "$f" "$RESPALDO/oci8/"; done
printf 'IC_DIR=%s\nCLIENTE=%s\nOCI8=%s\n' "$IC_DIR" "$CLIENTE_ANTES" "$OCI8_ANTES" > "$RESPALDO/oci8/info.txt"
rutas=()
for p in etc/php.ini etc/php.d etc/php-fpm.conf etc/php-fpm.d etc/httpd/conf.d/php.conf; do
    if [ -e "/$p" ]; then rutas+=("$p"); fi
done
tar -czf "$RESPALDO/config.tgz" -C / "${rutas[@]}"

info "Repositorios: EPEL, CodeReady Builder y Remi"
rpm -q "oracle-epel-release-el$EL" >/dev/null 2>&1 || dnf -y install "oracle-epel-release-el$EL"
dnf config-manager --set-enabled "ol${EL}_codeready_builder" \
    || aviso "No se pudo activar ol${EL}_codeready_builder; actívelo si dnf pide dependencias."
rpm -q remi-release >/dev/null 2>&1 || dnf -y install "https://rpms.remirepo.net/enterprise/remi-release-$EL.rpm"
grep -q "$DESTINO" <<<"$(dnf -q module list php 2>/dev/null || true)" || fallo "El repositorio no ofrece el módulo php:$DESTINO."

if [ -n "$APP_USER" ]; then
    artisan down
    APP_OK=1
    info "App en mantenimiento ($APP_DIR)"
fi

info "Retirando el OCI8 de PHP 8.3 (respaldado; el Instant Client no se toca)"
quitar_oci8_rpm
for f in $OCI8_INIS; do
    if [ -e "$f" ]; then mv -f "$f" "$RESPALDO/oci8/"; fi
done

info "Cambiando el módulo php: $stream -> $DESTINO"
cambiar_modulo "$DESTINO"
dnf -y install "${EXTS_APP[@]}"
[ "$(version_php)" = "8.5" ] || fallo "PHP CLI quedó en $(version_php)."

# OCI8 para 8.5: paquete solo si enlaza con la misma versión del Instant Client (RPM) que ya existe
OCI8_RPM="$(dnf -q repoquery --latest-limit 1 --qf '%{name}' --whatprovides php-oci8 2>/dev/null | awk 'NF' | head -1 || true)"
LIB_REQ=""
if [ -n "$OCI8_RPM" ]; then
    LIB_REQ="$(dnf -q repoquery --latest-limit 1 --requires "$OCI8_RPM" 2>/dev/null | sed -nE 's/^libclntsh\.so\.([0-9]+).*/\1/p' | head -1 || true)"
fi
if [ -z "${OCI8_MODO:-}" ]; then
    if [ -n "$OCI8_RPM" ] && [ -n "$PKG_IC" ] && [ "$LIB_REQ" = "$IC_MAJOR" ]; then OCI8_MODO="rpm"; else OCI8_MODO="compilar"; fi
fi
info "OCI8 para 8.5: $OCI8_MODO (${OCI8_RPM:-sin paquete en Remi} pide libclntsh.so.${LIB_REQ:-?}; este servidor usa la $IC_MAJOR)"

if [ "$OCI8_MODO" = "rpm" ]; then
    dnf -y install "${OCI8_RPM:-php-oci8}"
    while read -r f; do
        [ -n "$f" ] || continue
        if ! cmp -s "$RESPALDO/oci8/$(basename "$f")" "$f"; then
            aviso "Compare los ajustes de OCI8: diff $RESPALDO/oci8/$(basename "$f") $f"
        fi
    done < "$RESPALDO/oci8/inis.txt"
else
    info "Compilando OCI8 $OCI8_VER contra $IC_DIR"
    dnf -y install php-devel gcc make autoconf
    sdk_ok || dnf -y install "$SDK_NVR"
    sdk_ok || fallo "Siguen faltando los encabezados del Instant Client (oci.h)."
    build="$(mktemp -d /root/oci8-build.XXXXXX)"
    curl -fsSL "https://pecl.php.net/get/oci8-$OCI8_VER.tgz" -o "$build/oci8.tgz"
    tar -xzf "$build/oci8.tgz" -C "$build"
    ( cd "$build/oci8-$OCI8_VER" && phpize && ./configure --with-oci8="instantclient,$IC_DIR" \
        && make -j"$(nproc)" && make install ) > "$RESPALDO/oci8/compilacion.log" 2>&1 \
        || fallo "Falló la compilación de OCI8; ver $RESPALDO/oci8/compilacion.log"
    rm -rf "$build"
    if command -v restorecon >/dev/null; then restorecon "$(ext_dir)/oci8.so"; fi
    while read -r f; do   # devolver los ini originales (con sus ajustes oci8.*)
        if [ -n "$f" ] && [ -f "$RESPALDO/oci8/$(basename "$f")" ]; then cp -a "$RESPALDO/oci8/$(basename "$f")" "$f"; fi
    done < "$RESPALDO/oci8/inis.txt"
    tiene_mod oci8 || echo "extension=oci8.so" > /etc/php.d/20-oci8.ini
fi

info "Verificando"
verificar_extensiones
if grep -qi 'already loaded' <<<"$(php -m 2>&1)"; then
    aviso "OCI8 se carga dos veces: deje una sola línea extension=oci8.so en: $(grep -lsE '^\s*extension\s*=.*oci8' /etc/php.ini /etc/php.d/*.ini | tr '\n' ' ' || true)"
fi
CLIENTE_DESPUES="$(cliente_oci)"
[ "${CLIENTE_DESPUES%%.*}" = "$IC_MAJOR" ] || fallo "OCI8 quedó con otro cliente Oracle: $CLIENTE_ANTES -> ${CLIENTE_DESPUES:-ninguno}"
[ "$CLIENTE_DESPUES" = "$CLIENTE_ANTES" ] || aviso "Cliente Oracle $CLIENTE_ANTES -> $CLIENTE_DESPUES (misma versión mayor)."
info "OCI8 $(php -r 'echo phpversion("oci8");') con cliente Oracle $CLIENTE_DESPUES (antes: OCI8 $OCI8_ANTES, cliente $CLIENTE_ANTES)"
verificar_config
nuevos="$(find /etc/php.ini.rpmnew /etc/php.d /etc/php-fpm.conf.rpmnew /etc/php-fpm.d \( -name '*.rpmnew' -o -name '*.rpmsave' \) 2>/dev/null || true)"
[ -z "$nuevos" ] || aviso "Revise estos archivos de configuración (no se aplicaron solos):"$'\n'"$nuevos"

reiniciar_servicios

if [ "$APP_OK" -eq 1 ]; then
    BD_DESPUES="$(prueba_bd)"
    info "Prueba de conexión: antes '${BD_ANTES:-falló}' · ahora '${BD_DESPUES:-falló}'"
    if [ -n "$BD_DESPUES" ] && { [ -z "$BD_ANTES" ] || [ "$BD_DESPUES" = "$BD_ANTES" ]; }; then
        artisan queue:restart || aviso "queue:restart falló: reinicie los workers a mano."
        artisan up
        APP_OK=0
        info "App fuera de mantenimiento"
    else
        aviso "La conexión no responde igual que antes: la app queda en mantenimiento."
        aviso "Revise $APP_DIR/storage/logs; para volver a PHP 8.3: $0 --rollback $RESPALDO"
    fi
fi

EN_CURSO=0
info "✅ PHP $(php -r 'echo PHP_VERSION;') con OCI8 sobre el mismo Instant Client ($IC_DIR)"
info "Respaldo para revertir: $0 --rollback $RESPALDO"

# Cómo usarlo en el servidor:
#   1. Copiar el archivo (o crearlo con: nano actualizar_php_85.sh y pegar el contenido)
#   2. chmod +x actualizar_php_85.sh
#   3. sudo ./actualizar_php_85.sh --check /var/www/AppRNP   # revisar primero; no cambia nada
#   4. sudo ./actualizar_php_85.sh /var/www/AppRNP
