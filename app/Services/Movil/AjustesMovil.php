<?php

namespace App\Services\Movil;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ajustes de RNP MÓVIL editables desde el panel (Ajustes > RNP Móvil).
 * Se guardan en la tabla `settings` con prefijo `movil_` y, si no están vacíos,
 * sobrescriben config('movil.*') en cada arranque. Vacío = usar el valor del .env.
 */
final class AjustesMovil
{
    /** clave en settings => [ruta en config('movil'), tipo, etiqueta, ayuda] */
    public const CAMPOS = [
        'movil_estricto_a' => ['estricto.A', 'bool', 'Modo estricto nivel A', 'Datos personales por DNI. Estricto = exige sesión de dispositivo.'],
        'movil_estricto_b' => ['estricto.B', 'bool', 'Modo estricto nivel B', 'Escritura (preregistro, traslado, tickets).'],
        'movil_estricto_c' => ['estricto.C', 'bool', 'Modo estricto nivel C', 'Catálogos y contenido.'],
        'movil_version_minima' => ['version_minima', 'string', 'Versión mínima de la app', 'Menor a esto responde 426 ACTUALIZAR_APP.'],
        'movil_exentos_sesion' => ['exentos_sesion', 'lista', 'API keys exentas de sesión', 'Nombres (app_name) separados por coma, p. ej. kioskos.'],
        'movil_sesion_duracion' => ['sesion.duracion', 'int', 'Duración de la sesión (segundos)', '1800 = 30 minutos.'],
        'movil_firma_exigir' => ['firma.exigir', 'bool', 'Exigir firma por petición', 'Cada petición firmada con la llave del teléfono: un token copiado no sirve fuera de la app.'],
        'movil_firma_ventana' => ['firma.ventana_segundos', 'int', 'Firma: tolerancia de reloj (segundos)', '120 = dos minutos de diferencia entre la hora de la petición y la del servidor.'],

        'movil_limite_a_inst' => ['limites.nivel-a.0', 'int', 'Nivel A: por instalación / min', ''],
        'movil_limite_a_ip' => ['limites.nivel-a.1', 'int', 'Nivel A: por IP / min', '0 = sin límite.'],
        'movil_limite_b_inst' => ['limites.nivel-b.0', 'int', 'Nivel B: por instalación / min', ''],
        'movil_limite_b_ip' => ['limites.nivel-b.1', 'int', 'Nivel B: por IP / min', '0 = sin límite.'],
        'movil_limite_c_inst' => ['limites.nivel-c.0', 'int', 'Nivel C: por instalación / min', ''],
        'movil_limite_c_ip' => ['limites.nivel-c.1', 'int', 'Nivel C: por IP / min', '0 = sin límite.'],
        'movil_limite_desafio' => ['limites.desafio', 'int', 'Desafío: por IP / min', '0 = sin límite.'],
        'movil_limite_sesion_inst' => ['limites.sesion.0', 'int', 'Sesión: por instalación / min', ''],
        'movil_limite_sesion_ip' => ['limites.sesion.1', 'int', 'Sesión: por IP / min', '0 = sin límite.'],
        'movil_limite_token_min' => ['limites.token.0', 'int', 'Token: por instalación / min', ''],
        'movil_limite_token_hora' => ['limites.token.1', 'int', 'Token: por instalación / hora', ''],

        'movil_secrets_dir' => ['secrets_dir', 'ruta_dir', 'Carpeta de secretos', 'Ahí se buscan sesion.key, sesion.pub y Apple_App_Attestation_Root_CA.pem si no se indica ruta individual.'],
        'movil_jwt_iss' => ['jwt.iss', 'string', 'JWT emisor (iss)', ''],
        'movil_jwt_kid' => ['jwt.kid', 'string', 'JWT kid actual', ''],
        'movil_jwt_privada' => ['jwt.privada', 'ruta', 'Ruta llave privada ES256', ''],
        'movil_jwt_publica' => ['jwt.publica', 'ruta', 'Ruta llave pública ES256', ''],
        'movil_jwt_kid_anterior' => ['jwt.kid_anterior', 'string', 'JWT kid anterior (rotación)', 'Vaciar una hora después de rotar.'],
        'movil_jwt_publica_anterior' => ['jwt.publica_anterior', 'ruta', 'Ruta llave pública anterior', ''],

        'movil_android_package' => ['play_integrity.package', 'string', 'Package Android', ''],
        'movil_play_integrity_json' => ['play_integrity.cuenta_servicio', 'ruta', 'Cuenta de servicio Play Integrity (JSON)', 'Por defecto reutiliza la de Google Wallet.'],
        'movil_play_exigir_licencia' => ['play_integrity.exigir_licencia', 'bool', 'Exigir licencia de Play', 'appLicensingVerdict = LICENSED.'],
        'movil_app_attest_team_id' => ['app_attest.team_id', 'string', 'Team ID de Apple', 'Por defecto el de Wallet.'],
        'movil_ios_bundle_id' => ['app_attest.bundle_id', 'string', 'Bundle ID iOS', ''],
        'movil_app_attest_app_id' => ['app_attest.app_id', 'string', 'App ID de App Attest', 'Si se deja vacío se arma como TEAMID.bundle.'],
        'movil_app_attest_root_ca' => ['app_attest.root_ca', 'ruta', 'Ruta Apple App Attestation Root CA', ''],
        'movil_app_attest_development' => ['app_attest.aceptar_development', 'bool', 'Aceptar entorno development de Apple', 'Solo apptest.'],

        'movil_bypass_habilitado' => ['bypass.habilitado', 'bool', 'Bypass de pruebas habilitado', 'Solo apptest. En producción el archivo BypassPruebas.php no existe.'],
        'movil_bypass_secreto' => ['bypass.secreto', 'secreto', 'Secreto X-Dev-Bypass', ''],
        'movil_bypass_instalaciones' => ['bypass.instalaciones', 'lista', 'Instalaciones autorizadas', 'UUID separados por coma.'],

        'movil_token_ttl' => ['token_consulta.ttl', 'int', 'Vigencia del token de consulta (segundos)', ''],
        'movil_token_max_usos' => ['token_consulta.max_usos', 'int', 'Usos máximos por token', ''],
        'movil_v2_certificado_conservar' => ['campos_v2.certificado.conservar', 'lista', 'Certificado v2: campos a conservar', 'Claves de primer nivel separadas por coma. Vacío = todos.'],
        'movil_v2_certificado_quitar' => ['campos_v2.certificado.quitar', 'lista', 'Certificado v2: campos a quitar', 'Claves eliminadas en niveles anidados.'],
        'movil_v2_arbol_conservar' => ['campos_v2.arbol.conservar', 'lista', 'Árbol v2: campos a conservar', ''],
        'movil_v2_arbol_quitar' => ['campos_v2.arbol.quitar', 'lista', 'Árbol v2: campos a quitar', 'P. ej. el DNI de los familiares.'],

        'movil_alertas_correo' => ['alertas.correo', 'correo', 'Correo para alertas', 'Vacío = solo al log.'],
        'movil_alertas_llave_invalida' => ['alertas.llave_invalida_hora', 'int', 'Umbral: llaves inválidas / hora', ''],
        'movil_alertas_dni_distintos' => ['alertas.dni_distintos_hora', 'int', 'Umbral: DNI distintos por IP o instalación / hora', ''],
        'movil_alertas_atestacion_fallida' => ['alertas.atestacion_fallida_hora', 'int', 'Umbral: atestaciones fallidas / hora', ''],
        'movil_alertas_sesion_requerida' => ['alertas.sesion_requerida_hora', 'int', 'Umbral: peticiones sin sesión / hora', ''],
        'movil_alertas_ips_instalacion' => ['alertas.ips_por_instalacion_hora', 'int', 'Umbral: IP distintas por instalación / hora', ''],
    ];

    /** Secciones del formulario del panel: id => [título, descripción, icono tabler, campos]. */
    public const SECCIONES = [
        'modo' => ['Modo y versión', 'Nivel A = datos personales por DNI, B = escritura, C = catálogos. En observación solo se registra; en estricto se bloquea.', 'ti ti-shield-lock',
            ['movil_estricto_a', 'movil_estricto_b', 'movil_estricto_c', 'movil_firma_exigir', 'movil_firma_ventana', 'movil_version_minima', 'movil_exentos_sesion', 'movil_sesion_duracion']],
        'limites' => ['Límites de peticiones', 'Peticiones por minuto por teléfono (la instalación de la sesión de dispositivo). El servidor está detrás de un balanceador y ve la misma IP para todos: el límite por IP va en 0 (sin límite) para que no lo comparta todo el país. Al superarlas la API responde 429 con Retry-After.', 'ti ti-gauge',
            ['movil_limite_a_inst', 'movil_limite_a_ip', 'movil_limite_b_inst', 'movil_limite_b_ip', 'movil_limite_c_inst', 'movil_limite_c_ip', 'movil_limite_desafio', 'movil_limite_sesion_inst', 'movil_limite_sesion_ip', 'movil_limite_token_min', 'movil_limite_token_hora']],
        'jwt' => ['Sesión de dispositivo (JWT)', 'Llaves ES256 con las que se firman las sesiones. Para rotar: nuevo kid y nuevas llaves; la anterior queda aceptada una hora.', 'ti ti-key',
            ['movil_secrets_dir', 'movil_jwt_iss', 'movil_jwt_kid', 'movil_jwt_privada', 'movil_jwt_publica', 'movil_jwt_kid_anterior', 'movil_jwt_publica_anterior']],
        'android' => ['Atestación Android (Play Integrity)', 'Cuenta de servicio de Google Cloud con la Play Integrity API habilitada en el proyecto vinculado a Play Console.', 'ti ti-brand-android',
            ['movil_android_package', 'movil_play_integrity_json', 'movil_play_exigir_licencia']],
        'ios' => ['Atestación iOS (App Attest)', 'El App ID es TEAMID.bundle. La raíz de Apple se descarga de apple.com/certificateauthority.', 'ti ti-brand-apple',
            ['movil_app_attest_team_id', 'movil_ios_bundle_id', 'movil_app_attest_app_id', 'movil_app_attest_root_ca', 'movil_app_attest_development']],
        'bypass' => ['Bypass de pruebas', 'Permite crear sesión sin atestación desde emuladores. Solo apptest: en producción el archivo BypassPruebas.php se elimina en el despliegue.', 'ti ti-flask',
            ['movil_bypass_habilitado', 'movil_bypass_secreto', 'movil_bypass_instalaciones']],
        'token' => ['Token por escaneo y minimización', 'Tokens opacos por propósito (certificado, árbol, wallet) y campos que devuelven los endpoints v2.', 'ti ti-qrcode',
            ['movil_token_ttl', 'movil_token_max_usos', 'movil_v2_certificado_conservar', 'movil_v2_certificado_quitar', 'movil_v2_arbol_conservar', 'movil_v2_arbol_quitar']],
        'alertas' => ['Alertas', 'El comando movil:alertas corre cada hora y avisa por log y, si se indica, por correo.', 'ti ti-bell',
            ['movil_alertas_correo', 'movil_alertas_llave_invalida', 'movil_alertas_dni_distintos', 'movil_alertas_atestacion_fallida', 'movil_alertas_sesion_requerida', 'movil_alertas_ips_instalacion']],
    ];

    /** Filas de la tabla de límites: [alcance, campo por instalación, campo por IP, nota]. */
    public const LIMITES = [
        ['Nivel A · datos personales', 'movil_limite_a_inst', 'movil_limite_a_ip', ''],
        ['Nivel B · escritura', 'movil_limite_b_inst', 'movil_limite_b_ip', ''],
        ['Nivel C · catálogos', 'movil_limite_c_inst', 'movil_limite_c_ip', ''],
        ['Desafío de sesión', null, 'movil_limite_desafio', ''],
        ['Creación de sesión', 'movil_limite_sesion_inst', 'movil_limite_sesion_ip', ''],
        ['Token por escaneo', 'movil_limite_token_min', 'movil_limite_token_hora', 'El segundo valor es por instalación y por hora.'],
    ];

    /**
     * Valores recomendados por el plan de remediación: clave => [valor en formato del
     * formulario (null = se calcula en recomendado()), motivo]. El formulario los propone
     * cuando no hay valor guardado y el botón "Restablecer recomendados" los vuelve a cargar.
     */
    public const RECOMENDADOS = [
        'movil_estricto_a' => ['1', 'Datos personales: exigir sesión de dispositivo en cuanto el build con sesión esté en tiendas.'],
        'movil_estricto_b' => ['1', 'Escritura: evita envíos masivos desde fuera de la app.'],
        'movil_estricto_c' => ['0', 'Catálogos sin datos personales; la app sigue mostrando pantallas públicas aunque falle la sesión.'],
        'movil_sesion_duracion' => ['1800', '30 minutos: renueva sin molestar y acota el uso de un JWT robado.'],
        'movil_firma_exigir' => ['1', 'Sin firma del teléfono un token copiado se puede usar desde cualquier herramienta. Activar cuando el build que firma esté en tiendas.'],
        'movil_firma_ventana' => ['120', 'Dos minutos cubren el retraso de red; la app corrige su reloj con la hora del servidor.'],
        'movil_limite_a_inst' => ['10', 'Plan de remediación, medida 1.'],
        'movil_limite_a_ip' => ['0', 'Detrás del balanceador todos llegan con la misma IP: 0 = sin límite por IP.'],
        'movil_limite_b_inst' => ['5', 'Plan de remediación, medida 1.'],
        'movil_limite_b_ip' => ['0', 'Detrás del balanceador todos llegan con la misma IP: 0 = sin límite por IP.'],
        'movil_limite_c_inst' => ['60', 'Plan de remediación, medida 1.'],
        'movil_limite_c_ip' => ['0', 'Detrás del balanceador todos llegan con la misma IP: 0 = sin límite por IP.'],
        'movil_limite_desafio' => ['0', 'Detrás del balanceador todos llegan con la misma IP: 0 = sin límite por IP.'],
        'movil_limite_sesion_inst' => ['5', 'Una sesión dura 30 minutos; más de 5 por minuto es abuso.'],
        'movil_limite_sesion_ip' => ['0', 'Detrás del balanceador todos llegan con la misma IP: 0 = sin límite por IP.'],
        'movil_limite_token_min' => ['5', 'Un escaneo por consulta; 5 por minuto cubre el uso normal.'],
        'movil_limite_token_hora' => ['20', 'Frena la enumeración de DNI desde una sola instalación.'],
        'movil_jwt_iss' => [null, 'Dominio de la app (APP_URL); el JWT solo vale para este emisor.'],
        'movil_android_package' => ['info.rnphn.sin_rnp', 'Package de la app en Play Console.'],
        'movil_play_exigir_licencia' => ['0', 'Solo si toda instalación viene de Play; bloquearía las pruebas internas.'],
        'movil_ios_bundle_id' => ['rnphn.info.sinrnphn80', 'Bundle ID de la app en App Store Connect.'],
        'movil_app_attest_development' => ['0', 'Solo apptest; en producción Apple emite atestaciones de producción.'],
        'movil_bypass_habilitado' => ['0', 'Solo apptest; en producción además se elimina BypassPruebas.php.'],
        'movil_token_ttl' => ['600', '10 minutos: suficiente para abrir certificado, árbol y wallet tras un escaneo.'],
        'movil_token_max_usos' => ['3', 'Un uso por propósito; frena la reutilización del token.'],
        'movil_v2_arbol_quitar' => ['NumeroIdentidad', 'No exponer el DNI de los familiares en el árbol.'],
        'movil_alertas_llave_invalida' => ['100', 'Umbral del plan de remediación.'],
        'movil_alertas_dni_distintos' => ['30', 'Umbral del plan de remediación.'],
        'movil_alertas_atestacion_fallida' => ['20', 'Umbral del plan de remediación.'],
        'movil_alertas_sesion_requerida' => ['100', 'Umbral del plan de remediación.'],
        'movil_alertas_ips_instalacion' => ['5', 'Umbral del plan de remediación.'],
    ];

    /** Valor recomendado en formato del formulario, o null si el campo no tiene recomendación. */
    public static function recomendado(string $clave): ?string
    {
        if (!isset(self::RECOMENDADOS[$clave])) {
            return null;
        }

        return self::RECOMENDADOS[$clave][0] ?? match ($clave) {
            'movil_jwt_iss' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'app.rnp.hn',
        };
    }

    /** Etiquetas de los ajustes cuyo valor en uso no coincide con el recomendado. */
    public static function difierenDeRecomendado(): array
    {
        $difieren = [];
        foreach (array_keys(self::RECOMENDADOS) as $clave) {
            [$ruta, $tipo, $etiqueta] = self::CAMPOS[$clave];
            $recomendado = (string) self::recomendado($clave);
            $enUso = config("movil.$ruta");
            $igual = match ($tipo) {
                'bool' => (bool) $enUso === ($recomendado === '1'),
                'int' => (int) $enUso === (int) $recomendado,
                'lista' => array_values((array) $enUso) === self::convertir($recomendado, 'lista'),
                default => rtrim((string) $enUso, '/\\') === rtrim($recomendado, '/\\'),
            };
            if (!$igual) {
                $difieren[] = $etiqueta;
            }
        }

        return $difieren;
    }

    /** El bypass de pruebas solo existe en apptest; en producción el archivo no está. */
    public static function bypassDisponible(): bool
    {
        // Primero el archivo: con el autoload optimizado de Composer generado en apptest, la clase
        // sigue en el classmap aunque el archivo no exista, y class_exists() falla al incluirlo.
        return is_file(__DIR__ . '/BypassPruebas.php') && class_exists(BypassPruebas::class);
    }

    /**
     * Estado efectivo para el resumen del panel y movil:config.
     * @return array<int, array{0: string, 1: string, 2: string|null}>  [etiqueta, valor, ok|aviso|error|null]
     */
    public static function estado(): array
    {
        $c = config('movil');
        $modo = fn ($n) => $c['estricto'][$n] ? 'estricto' : 'observación';
        $archivo = fn (?string $ruta) => $ruta && is_readable($ruta) ? [$ruta, 'ok'] : [($ruta ?: '(sin ruta)') . ' · no encontrado', 'error'];
        $bypassArchivo = self::bypassDisponible();

        $difieren = self::difierenDeRecomendado();
        $uso = UsoPlayIntegrity::hoy();
        // ?? 80: con la configuración en caché de antes de este cambio la clave aún no existe.
        $usoAlto = $uso['porcentaje'] >= (int) ($c['alertas']['cuota_play_porcentaje'] ?? 80);
        // Las etiquetas de estado son de archivos (encontrado / falta); aquí solo aplica "revisar".
        $estadoCuota = $usoAlto || $uso['cuota_servidor'] > 0 || $uso['cuota_telefono'] > 0 ? 'aviso' : null;

        return [
            ['Valores recomendados', $difieren ? 'Por revisar: ' . implode(', ', $difieren) : 'todos en uso', $difieren ? 'aviso' : null],
            ['Modo por nivel', 'A ' . $modo('A') . ' · B ' . $modo('B') . ' · C ' . $modo('C'), null],
            // ?? false: con la configuración en caché de antes de este cambio la clave aún no existe.
            ['Firma por petición', ($c['firma']['exigir'] ?? false) ? 'exigida' : 'observación (se verifica y solo se registra)', null],
            ['Versión mínima de la app', (string) $c['version_minima'], null],
            ['API keys exentas de sesión', implode(', ', $c['exentos_sesion']) ?: '(ninguna)', null],
            ['Llave privada JWT', ...$archivo($c['jwt']['privada'])],
            ['Llave pública JWT', ...$archivo($c['jwt']['publica'])],
            ['Cuenta de servicio Play Integrity', ...$archivo($c['play_integrity']['cuenta_servicio'])],
            ['Play Integrity hoy (aprox.)', "{$uso['disponibles']} disponibles de {$uso['limite']} · usadas {$uso['verificaciones']} ({$uso['porcentaje']} %) · rechazos por cuota: {$uso['cuota_servidor']} en servidor, {$uso['cuota_telefono']} en teléfonos · reinicia {$uso['reinicio']->format('d-m H:i')}",
                $estadoCuota],
            ['App ID de App Attest', $c['app_attest']['app_id'] ?: 'falta Team ID o App ID', $c['app_attest']['app_id'] ? null : 'error'],
            ['Raíz Apple App Attestation', ...$archivo($c['app_attest']['root_ca'])],
            ['Bypass de pruebas', ($c['bypass']['habilitado'] ? 'habilitado (' . count($c['bypass']['instalaciones']) . ' instalaciones)' : 'deshabilitado') . ' · archivo ' . ($bypassArchivo ? 'presente' : 'ausente'),
                $c['bypass']['habilitado'] || $bypassArchivo ? 'aviso' : 'ok'],
            ['Correo de alertas', $c['alertas']['correo'] ?: '(solo log)', null],
        ];
    }

    /** Sobrescribe config('movil') con los ajustes guardados en la tabla settings. */
    public static function aplicar(): void
    {
        try {
            $guardados = DB::table('settings')->whereIn('key', array_keys(self::CAMPOS))->pluck('value', 'key')
                ->filter(fn ($v) => $v !== null && trim((string) $v) !== '');
        } catch (Throwable) {
            return; // sin base de datos (instalador, pruebas con otra conexión)
        }
        if ($guardados->isEmpty()) {
            return;
        }

        if ($dir = $guardados->get('movil_secrets_dir')) {
            $dir = rtrim(trim($dir), '/\\');
            config([
                'movil.secrets_dir' => $dir,
                'movil.jwt.privada' => "$dir/sesion.key",
                'movil.jwt.publica' => "$dir/sesion.pub",
                'movil.app_attest.root_ca' => "$dir/Apple_App_Attestation_Root_CA.pem",
            ]);
        }

        foreach (self::CAMPOS as $clave => [$ruta, $tipo]) {
            if ($clave !== 'movil_secrets_dir' && $guardados->has($clave)) {
                config(["movil.$ruta" => self::convertir($guardados[$clave], $tipo)]);
            }
        }

        // App ID derivado cuando cambió el Team ID o el bundle pero no se fijó el App ID.
        if (!$guardados->has('movil_app_attest_app_id') && config('movil.app_attest.team_id')) {
            config(['movil.app_attest.app_id' => config('movil.app_attest.team_id') . '.' . config('movil.app_attest.bundle_id')]);
        }
    }

    public static function convertir(string $valor, string $tipo): mixed
    {
        $valor = trim($valor);

        return match ($tipo) {
            'bool' => in_array(strtolower($valor), ['1', 'on', 'true', 'si', 'sí'], true),
            'int' => (int) $valor,
            'lista' => array_values(array_filter(array_map('trim', explode(',', $valor)))),
            default => $valor,
        };
    }

    /** Reglas de validación del formulario. */
    public static function reglas(): array
    {
        $porTipo = [
            'bool' => 'nullable|in:0,1',
            'int' => 'nullable|integer|min:0|max:1000000',
            'lista' => 'nullable|string|max:2000',
            'correo' => 'nullable|email|max:255',
            'secreto' => 'nullable|string|max:255',
        ];
        $reglas = [];
        foreach (self::CAMPOS as $clave => [, $tipo]) {
            $reglas[$clave] = $porTipo[$tipo] ?? 'nullable|string|max:255';
        }

        return $reglas;
    }

    /** Valor efectivo (config) en texto, para mostrarlo como referencia en el formulario. */
    public static function efectivo(string $clave): string
    {
        [$ruta, $tipo] = self::CAMPOS[$clave];
        $v = config("movil.$ruta");

        return match (true) {
            $tipo === 'bool' => $v ? 'Sí' : 'No',
            $tipo === 'secreto' => $v ? '(definido)' : '(vacío)',
            is_array($v) => implode(', ', $v),
            default => (string) $v,
        };
    }
}
