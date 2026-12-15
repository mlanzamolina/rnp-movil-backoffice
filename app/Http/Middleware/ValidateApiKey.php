<?php

namespace App\Http\Middleware;

use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Models\ApiKey;
use App\Models\ApiLog;
use App\Models\Parametros;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Autentica la X-API-KEY, autoriza por versión (api_keys.version) y por nombre de ruta (api_keys.permissions)
 * y deja cada petición en la bitácora apilogs sin secretos ni datos personales.
 */
class ValidateApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);
        $uuid = (string) Str::uuid();

        $apiKey = $request->header('X-API-KEY');
        if (!$apiKey) {
            return $this->denegar($request, $apiKey, 401, 'NO_AUTORIZADO', 'API Key no proporcionada', $uuid, $startTime);
        }

        $key = ApiKey::where('api_key', $apiKey)->where('status', 1)->first();
        if (!$key) {
            return $this->denegar($request, $apiKey, 401, 'NO_AUTORIZADO', 'API Key inválida', $uuid, $startTime);
        }
        $request->attributes->set('api_key_app', $key->app_name);

        // expires_at nulo = sin vencimiento.
        if ($key->expires_at && Carbon::now()->diffInDays(Carbon::parse($key->expires_at), false) < 0) {
            return $this->denegar($request, $apiKey, 401, 'NO_AUTORIZADO', 'API Key expirada', $uuid, $startTime);
        }

        $version = ApiKey::versionDeRuta($request->path());
        // Sin la columna api_keys.version (migración aún no aplicada) toda llave cuenta como v1.
        if (($key->version ?? 'v1') !== $version) {
            return $this->denegar($request, $apiKey, 403, 'PERMISO_DENEGADO', "API Key no habilitada para la API {$version}", $uuid, $startTime);
        }

        $routeName = $request->route()?->getName() ?? 'sin_nombre';
        if (!in_array($routeName, $key->permissions ?? [], true)) {
            $this->registerLog($request, $apiKey, "Permiso denegado para la ruta: {$routeName}", 'fail', 403, $uuid, $startTime);

            return $this->respuestaError($request, 403, 'PERMISO_DENEGADO', 'No tienes permiso para acceder a esta ruta.');
        }

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            // Se renderiza aquí (con las reglas de bootstrap/app.php) para dejar en
            // la bitácora el HTTP y el cuerpo que realmente recibió el cliente.
            $handler = app(ExceptionHandler::class);
            $handler->report($e);
            $response = $handler->render($request, $e);
            $this->registerLog($request, $apiKey, "Error: {$e->getMessage()}", 'error', $response->getStatusCode(), $uuid, $startTime, $this->getResponseContent($response));

            return $response;
        }

        $status = $response->getStatusCode();
        $message = $status === 200 ? 'Acceso autorizado' : "Respuesta con estado {$status}";
        $this->registerLog($request, $apiKey, $message, 'success', $status, $uuid, $startTime, $this->getResponseContent($response));

        return $response;
    }

    private function denegar(Request $request, ?string $apiKey, int $http, string $codigo, string $mensaje, string $uuid, float $startTime)
    {
        $this->registerLog($request, $apiKey, $mensaje, 'fail', $http, $uuid, $startTime);

        return $this->respuestaError($request, $http, $codigo, $mensaje);
    }

    /** v2 responde {codigo, mensaje}; v1 conserva {error}. */
    private function respuestaError(Request $request, int $http, string $codigo, string $mensaje)
    {
        return $request->is('api/v2/*')
            ? ApiHelpers::codigo($http, $codigo, $mensaje)
            : response()->json(['error' => $mensaje], $http);
    }

    /**
     * La bitácora nunca debe tumbar la API: si apilogs no acepta la fila (tablespace lleno,
     * ORA-01653; columna faltante; BD caída) la petición sigue y el fallo queda en laravel.log,
     * una línea por minuto como máximo.
     */
    private function registerLog(Request $request, $apiKey, $message, $status, $httpStatus, $uuid, $startTime, $responseBody = null)
    {
        try {
            $this->guardarLog($request, $apiKey, $message, $status, $httpStatus, $uuid, $startTime, $responseBody);
        } catch (Throwable $e) {
            try {
                if (Cache::add('apilog_fallo', 1, 60)) {
                    Log::error('apilog_fallo', ['error' => mb_substr($e->getMessage(), 0, 300)]);
                }
            } catch (Throwable) {
                // Sin caché ni log disponibles: no hay dónde avisar y la petición debe continuar.
            }
        }
    }

    private function guardarLog(Request $request, $apiKey, $message, $status, $httpStatus, $uuid, $startTime, $responseBody = null)
    {
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);

        if (!Parametros::where('nombre', 'RegistrarLogs')->where('valor', '1')->exists()) {
            return;
        }

        $headers = $request->headers->all();
        foreach (['authorization', 'x-api-key', 'x-token-consulta', 'x-dev-bypass', 'cookie'] as $h) {
            if (isset($headers[$h])) {
                $headers[$h] = ['[oculto]'];
            }
        }
        // La key se guarda como app#hash para poder correlacionar sin exponerla.
        $apiKeyLog = $apiKey
            ? $request->attributes->get('api_key_app', 'desconocida') . '#' . substr(hash('sha256', $apiKey), 0, 12)
            : null;
        $sujeto = (string) ($request->attributes->get('dni') ?? $request->route('id') ?? $request->route('dni') ?? $request->input('dni') ?? '');
        $sujetoHash = preg_match('/^\d{13}$/', $sujeto) ? substr(hash('sha256', $sujeto), 0, 32) : null;

        $fila = [
            'uuid' => $uuid,
            'ip_address' => $request->ip(),
            'method' => $request->method(),
            // DNI u otros números en la ruta: solo quedan los últimos 4 dígitos.
            'endpoint' => preg_replace('/\d(?=\d{4})/', '*', $request->path()),
            'user_agent' => $request->header('User-Agent'),
            'headers' => json_encode($headers, JSON_UNESCAPED_UNICODE),
            'service_name' => $request->route()?->getName() ?? 'desconocido',
            'api_key' => $apiKeyLog,
            'instalacion_id' => mb_substr((string) $request->header('X-Instalacion-Id'), 0, 64) ?: null,
            'sujeto_hash' => $sujetoHash,
            'request_body' => json_encode($this->ocultar($request->all()), JSON_UNESCAPED_UNICODE),
            'response_body' => $this->cuerpoRespuesta($responseBody),
            'message' => mb_substr($message, 0, 4000, 'UTF-8'),
            'status' => $status,
            'http_status' => $httpStatus,
            'execution_time_ms' => $executionTime,
            'created_at' => Carbon::now('America/Tegucigalpa'),
        ];
        if (!self::columnasMovil()) {
            unset($fila['instalacion_id'], $fila['sujeto_hash']);
        }

        ApiLog::create($fila);
    }

    /**
     * ¿apilogs ya tiene instalacion_id y sujeto_hash? Mientras la migración no se haya podido
     * aplicar (en producción el DDL sobre apilogs lo hace la DBA) la bitácora se guarda sin
     * esas dos columnas, en vez de perderse entera. Se vuelve a consultar cada 5 minutos.
     */
    public static function columnasMovil(): bool
    {
        return (bool) Cache::remember('apilogs_columnas_movil', 300, function () {
            try {
                return Schema::hasColumn('apilogs', 'instalacion_id') && Schema::hasColumn('apilogs', 'sujeto_hash');
            } catch (Throwable) {
                return false;
            }
        });
    }

    /**
     * Cuerpo de respuesta apto para bitácora: JSON con secretos, Base64 y DNI
     * ocultos; '{}' si no es JSON (binarios, HTML) o si supera 10 KB ya depurado.
     */
    private function cuerpoRespuesta($cuerpo): ?string
    {
        if ($cuerpo === null) {
            return null;
        }

        $datos = is_string($cuerpo) ? json_decode($cuerpo, true) : $cuerpo;
        if (!is_array($datos)) {
            return '{}';
        }

        $json = json_encode($this->ocultar($datos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return strlen($json) > 10000 ? '{}' : $json;
    }

    private const SECRETOS = '/^(atestacion|integritytoken|attestation|assertion|tokensesion|tokens|desafio|certificado|paseapple|pasegoogle|foto|imgfoto|imghuella|(wsq_)?finger_\d+)$/i';
    private const SUJETOS = '/dni|identidad|linkcb|codigoqr|valorescaneado/i';
    private const MAX_TEXTO = 300; // Base64 (PDF, fotos, huellas, pases) nunca en bitácora.

    /** Oculta tokens, Base64 y cualquier texto largo; de un DNI deja solo los últimos 4 dígitos. */
    private function ocultar(array $datos): array
    {
        foreach ($datos as $clave => $valor) {
            if (is_string($clave) && preg_match(self::SECRETOS, $clave)) {
                $datos[$clave] = '[oculto]';
            } elseif (is_array($valor)) {
                $datos[$clave] = $this->ocultar($valor);
            } elseif (is_string($valor) && strlen($valor) > self::MAX_TEXTO) {
                $datos[$clave] = '[oculto]';
            } elseif (is_string($valor) && is_string($clave) && preg_match(self::SUJETOS, $clave)) {
                $datos[$clave] = preg_replace('/\d(?=\d{4})/', '*', $valor);
            }
        }

        return $datos;
    }

    private function getResponseContent($response): ?string
    {
        try {
            $content = $response->getContent();

            return is_string($content) ? $content : null; // BinaryFileResponse/StreamedResponse no tienen cuerpo
        } catch (Throwable) {
            return null;
        }
    }
}
