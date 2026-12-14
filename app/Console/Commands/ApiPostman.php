<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use RuntimeException;

/**
 * Genera la colección Postman y la tabla de rutas de la API a partir de las
 * rutas v2 registradas y de resources/postman/endpoints.php: la colección solo
 * contiene lo que existe y cada endpoint lleva su explicación.
 */
class ApiPostman extends Command
{
    public const COLECCION = 'docs/postman/API-App-RNP.postman_collection.json';
    public const TABLA = 'docs/API-V2-rutas.md';

    protected $signature = 'api:postman';
    protected $description = 'Genera docs/postman/API-App-RNP.postman_collection.json y docs/API-V2-rutas.md desde las rutas v2';

    /** Valores por defecto para los parámetros {x} de la URL cuando el endpoint no indica otro. */
    private const PARAMETROS = [
        'dni' => '{{DNI_PRUEBA}}',
        'guid' => '{{GUID_CERTIFICADO}}',
        'codigo' => '{{CODIGO_QR_DNI}}',
        'file' => '{{PKPASS_ARCHIVO}}',
        'id' => '{{NOTICIA_ID}}',
    ];

    public function handle(): int
    {
        [$coleccion, $tabla] = self::generar(require resource_path('postman/endpoints.php'));

        File::ensureDirectoryExists(dirname(base_path(self::COLECCION)));
        file_put_contents(base_path(self::COLECCION), $coleccion);
        file_put_contents(base_path(self::TABLA), $tabla);

        $this->info('Generados ' . self::COLECCION . ' y ' . self::TABLA);

        return self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: string} [JSON de la colección, tabla markdown]
     * @throws RuntimeException si hay rutas v2 sin metadatos o metadatos sin ruta
     */
    public static function generar(array $meta): array
    {
        $rutas = self::rutasV2($meta['endpoints']);

        $faltan = array_diff(array_keys($rutas), array_keys($meta['endpoints']));
        $sobran = array_diff(array_keys($meta['endpoints']), array_keys($rutas));
        if ($faltan || $sobran) {
            throw new RuntimeException('Rutas v2 sin metadatos: [' . implode(', ', $faltan) . '] · metadatos sin ruta: [' . implode(', ', $sobran) . ']');
        }

        $carpetas = [];
        $filas = ["# Rutas de la API v2\n", 'Generado por `php artisan api:postman` desde las rutas registradas. Las mismas rutas responden en v1 (`/api/...`) salvo la carpeta 00. El nombre de ruta es el que se marca en la llave.', '', '| Carpeta | Método | Ruta | Nombre de ruta | Nivel | Controlador | Qué hace |', '|---|---|---|---|---|---|---|'];

        foreach ($meta['carpetas'] as $claveCarpeta => [$nombre, $descripcion]) {
            $items = [];
            foreach ($meta['endpoints'] as $clave => $m) {
                if ($m['carpeta'] !== $claveCarpeta) {
                    continue;
                }
                $ruta = $rutas[$clave];
                [$nivel, $limite] = self::nivel($ruta);
                $items[] = self::peticion($clave, $m, $ruta, $nivel, $limite);
                $filas[] = sprintf(
                    '| %s | %s | `%s` | `%s` | %s | `%s` | %s |',
                    $nombre,
                    $ruta->methods()[0],
                    $ruta->uri(),
                    $ruta->getName(),
                    $nivel === 'v2' ? '—' : $nivel,
                    str_replace('App\\Http\\Controllers\\Api\\V2\\', '', ltrim($ruta->getActionName(), '\\')),
                    strtok(str_replace('|', '/', $m['descripcion']), "\n"),
                );
            }
            $carpetas[] = ['name' => $nombre, 'description' => $descripcion, 'item' => $items];
        }

        $sinCarpeta = array_diff(array_column($meta['endpoints'], 'carpeta'), array_keys($meta['carpetas']));
        if ($sinCarpeta) {
            throw new RuntimeException('Carpetas no declaradas: ' . implode(', ', array_unique($sinCarpeta)));
        }

        $coleccion = [
            'info' => [
                'name' => 'API App-RNP',
                'description' => $meta['descripcion'],
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'auth' => [
                'type' => 'apikey',
                'apikey' => [
                    ['key' => 'key', 'value' => 'X-API-KEY', 'type' => 'string'],
                    ['key' => 'value', 'value' => '{{X-API-KEY}}', 'type' => 'string'],
                    ['key' => 'in', 'value' => 'header', 'type' => 'string'],
                ],
            ],
            'variable' => array_map(
                fn ($clave, $v) => ['key' => $clave, 'value' => $v[0], 'description' => $v[1]],
                array_keys($meta['variables']),
                $meta['variables'],
            ),
            'item' => $carpetas,
        ];

        return [
            json_encode($coleccion, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n",
            implode("\n", $filas) . "\n",
        ];
    }

    /** @return array<string, Ruta> clave de metadatos => ruta v2 */
    private static function rutasV2(array $endpoints): array
    {
        $rutas = [];
        foreach (Route::getRoutes() as $ruta) {
            if (!str_starts_with($ruta->uri(), 'api/v2/')) {
                continue;
            }
            $clave = substr((string) $ruta->getName(), 3); // sin "v2."
            $conVerbo = $clave . '@' . $ruta->methods()[0];
            $rutas[isset($endpoints[$conVerbo]) ? $conVerbo : $clave] = $ruta;
        }

        return $rutas;
    }

    /** @return array{0: string, 1: string} [nivel, texto del límite] */
    private static function nivel(Ruta $ruta): array
    {
        $nivel = 'v2';
        $limite = '';
        foreach ($ruta->gatherMiddleware() as $mw) {
            if (str_starts_with($mw, 'sesion:')) {
                $nivel = substr($mw, 7);
            }
            if (str_starts_with($mw, 'throttle:')) {
                $valor = config('movil.limites.' . substr($mw, 9));
                $limite = match (substr($mw, 9)) {
                    'desafio' => "límite {$valor}/min por IP",
                    'token' => "límite {$valor[0]}/min y {$valor[1]}/hora por instalación",
                    default => "límite {$valor[0]}/min por instalación y {$valor[1]}/min por IP",
                };
            }
        }

        return [$nivel, $limite];
    }

    private static function peticion(string $clave, array $m, Ruta $ruta, string $nivel, string $limite): array
    {
        $path = preg_replace_callback(
            '/\{(\w+)\??\}/',
            fn ($x) => $m['ruta'][$x[1]] ?? self::PARAMETROS[$x[1]] ?? '{{' . strtoupper($x[1]) . '}}',
            substr($ruta->uri(), strlen('api/v2/')),
        );

        $headers = [
            ['key' => 'Accept', 'value' => 'application/json'],
            ['key' => 'X-Instalacion-Id', 'value' => '{{INSTALACION_ID}}', 'description' => 'Identificador de la instalación; debe coincidir con el de la sesión.'],
        ];
        if (!in_array($clave, ['dispositivo.desafio', 'dispositivo.sesion'], true)) {
            $headers[] = ['key' => 'Authorization', 'value' => 'Bearer {{TOKEN_SESION}}', 'description' => 'Sesión de dispositivo (JWT). En modo observación puede ir vacío.'];
        }
        foreach ($m['encabezados'] ?? [] as $k => $v) {
            $headers[] = ['key' => $k, 'value' => $v];
        }

        $query = [];
        $activos = [];
        foreach ($m['query'] ?? [] as $k => [$v, $ayuda]) {
            $query[] = ['key' => $k, 'value' => $v, 'description' => $ayuda, 'disabled' => $v === ''];
            if ($v !== '') {
                $activos[$k] = $v;
            }
        }
        $url = [
            'raw' => '{{BASE_URL}}/' . $path . ($activos ? '?' . http_build_query($activos) : ''),
            'host' => ['{{BASE_URL}}'],
            'path' => explode('/', $path),
        ];
        if ($query) {
            $url['query'] = $query;
        }

        $soloV2 = $nivel === 'v2' || str_starts_with($ruta->getName(), 'v2.dispositivo') || in_array($clave, ['token', 'certificadoNacimiento', 'arbolGenNuclear', 'paseWallet'], true);
        $pie = ($nivel === 'v2' ? 'Sin nivel' : "Nivel **{$nivel}**")
            . ($limite ? " · {$limite}" : '')
            . " · nombre de ruta `{$ruta->getName()}` (márquelo en la llave)"
            . ($soloV2 ? ' · solo v2.' : " · en v1: `{$ruta->methods()[0]} /api/" . substr($ruta->uri(), strlen('api/v2/')) . '`.');

        $request = [
            'method' => $ruta->methods()[0],
            'header' => $headers,
            'url' => $url,
            'description' => $m['descripcion'] . "\n\n---\n" . $pie,
        ];
        if (isset($m['cuerpo'])) {
            $request['header'][] = ['key' => 'Content-Type', 'value' => 'application/json'];
            $request['body'] = [
                'mode' => 'raw',
                'raw' => json_encode($m['cuerpo'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'options' => ['raw' => ['language' => 'json']],
            ];
        }

        $item = ['name' => $m['titulo'] ?? $clave, 'request' => $request];
        if (!empty($m['pruebas'])) {
            $item['event'] = [['listen' => 'test', 'script' => ['type' => 'text/javascript', 'exec' => explode("\n", $m['pruebas'])]]];
        }

        return $item;
    }
}
