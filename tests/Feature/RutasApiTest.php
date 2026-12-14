<?php

namespace Tests\Feature;

use App\Console\Commands\ApiPostman;
use App\Http\Middleware\ValidateApiKey;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Estructura de la API: v2 es la vigente y v1 responde exactamente las mismas
 * rutas (mismo nombre, verbo y controlador). Toda ruta tiene nombre porque las
 * llaves autorizan por nombre, y la colección Postman cubre exactamente v2.
 */
class RutasApiTest extends TestCase
{
    /** Rutas de sesión y token que solo existen en v2. */
    private const SOLO_V2 = ['v2.dispositivo.desafio', 'v2.dispositivo.sesion', 'v2.token', 'v2.certificadoNacimiento', 'v2.arbolGenNuclear', 'v2.paseWallet'];

    public function test_v1_y_v2_tienen_las_mismas_rutas_con_el_mismo_nombre_y_controlador(): void
    {
        $v1 = [];
        $v2 = [];
        foreach (Route::getRoutes() as $ruta) {
            $uri = $ruta->uri();
            if (!str_starts_with($uri, 'api/') || $uri === 'api/user') {
                continue;
            }
            $accion = ltrim($ruta->getActionName(), '\\');
            if (str_starts_with($uri, 'api/v2/')) {
                if (in_array($ruta->getName(), self::SOLO_V2, true)) {
                    continue;
                }
                $v2[$ruta->methods()[0] . ' ' . substr($uri, 7)] = [$ruta->getName(), $accion];
            } else {
                $v1[$ruta->methods()[0] . ' ' . substr($uri, 4)] = [$ruta->getName(), $accion];
            }
        }

        $this->assertGreaterThan(60, count($v1));
        $this->assertSame(array_keys($v1), array_keys($v2), 'v1 y v2 deben tener las mismas rutas, en el mismo orden');
        foreach ($v1 as $ruta => [$nombre, $accion]) {
            $this->assertSame('v2.' . $nombre, $v2[$ruta][0], "Nombre distinto en {$ruta}");
            $this->assertSame($accion, $v2[$ruta][1], "Controlador distinto en {$ruta}");
        }
    }

    public function test_toda_ruta_de_la_api_tiene_nombre_llave_y_controlador_v2(): void
    {
        foreach (Route::getRoutes() as $ruta) {
            if (!str_starts_with($ruta->uri(), 'api/') || $ruta->uri() === 'api/user') {
                continue;
            }

            $this->assertNotEmpty($ruta->getName(), 'Ruta sin nombre: ' . $ruta->uri());
            $this->assertContains(ValidateApiKey::class, $ruta->gatherMiddleware(), 'Sin X-API-KEY: ' . $ruta->uri());

            $accion = ltrim($ruta->getActionName(), '\\');
            $this->assertTrue(
                $accion === 'Closure' || str_starts_with($accion, 'App\\Http\\Controllers\\Api\\V2\\'),
                "Controlador fuera de Api\\V2 en {$ruta->uri()}: {$accion}",
            );
        }
    }

    /** En los controladores de la API solo viven las funciones que usan las rutas. */
    public function test_todo_metodo_publico_de_un_controlador_v2_tiene_ruta(): void
    {
        $enrutados = [];
        foreach (Route::getRoutes() as $ruta) {
            $enrutados[ltrim($ruta->getActionName(), '\\')] = true;
        }

        foreach (glob(app_path('Http/Controllers/Api/V2/*.php')) as $archivo) {
            $clase = 'App\\Http\\Controllers\\Api\\V2\\' . basename($archivo, '.php');
            foreach ((new \ReflectionClass($clase))->getMethods(\ReflectionMethod::IS_PUBLIC) as $metodo) {
                if ($metodo->class !== $clase || $metodo->isConstructor()) {
                    continue;
                }
                $this->assertArrayHasKey("{$clase}@{$metodo->name}", $enrutados, "Método público sin ruta: {$clase}@{$metodo->name}");
            }
        }

        $this->assertSame([], array_diff(scandir(app_path('Http/Controllers/Api')), ['.', '..', 'V2']), 'Solo debe existir Api/V2');
    }

    /** La colección Postman y la tabla de rutas se generan desde las rutas: deben estar al día. */
    public function test_la_coleccion_postman_cubre_exactamente_las_rutas_v2_y_esta_al_dia(): void
    {
        [$coleccion, $tabla] = ApiPostman::generar(require resource_path('postman/endpoints.php'));

        $normalizar = fn (string $s) => str_replace("\r\n", "\n", $s);
        $this->assertSame($normalizar($coleccion), $normalizar((string) file_get_contents(base_path(ApiPostman::COLECCION))), 'Corra php artisan api:postman');
        $this->assertSame($normalizar($tabla), $normalizar((string) file_get_contents(base_path(ApiPostman::TABLA))), 'Corra php artisan api:postman');

        $json = json_decode($coleccion, true);
        $this->assertSame('apikey', $json['auth']['type']);
        $peticiones = array_merge(...array_map(fn ($c) => $c['item'], $json['item']));
        $this->assertGreaterThan(70, count($peticiones));
        foreach ($peticiones as $p) {
            $this->assertNotEmpty($p['request']['description'], 'Sin explicación: ' . $p['name']);
        }
    }

    public function test_v2_rechaza_un_dni_mal_formado_con_el_contrato_de_error(): void
    {
        $this->withoutMiddleware(ValidateApiKey::class);

        $this->getJson('/api/v2/obtenerInscripcionNacimiento/123')
            ->assertStatus(404)
            ->assertJsonPath('codigo', 'NO_ENCONTRADO');
    }

    public function test_revision_de_arbol_quita_los_datos_reservados_en_cualquier_nivel(): void
    {
        $this->withoutMiddleware(ValidateApiKey::class);
        config(['soap.servicios.principal.url' => 'https://ws.test/WSAppsRNP.asmx']);
        Http::fake(['ws.test/*' => Http::response(
            '<?xml version="1.0" encoding="utf-8"?>'
            . '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body>'
            . '<Lst_RevisionArbolxPadreResponse xmlns="http://servicios.rnp.hn/"><Lst_RevisionArbolxPadreResult>'
            . '<RevArbolData><RevArbol><Nombres>Ana</Nombres><OPNumeroIdentidad>0801199000001</OPNumeroIdentidad>'
            . '<TelefonoContacto>99990000</TelefonoContacto><CorreoContacto>a@b.hn</CorreoContacto></RevArbol></RevArbolData>'
            . '</Lst_RevisionArbolxPadreResult></Lst_RevisionArbolxPadreResponse></soap:Body></soap:Envelope>'
        )]);

        $this->getJson('/api/v2/RevisionArbolxPadre/0801199012345')
            ->assertOk()
            ->assertJsonPath('data.0.RevArbolData.RevArbol.Nombres', 'Ana')
            ->assertJsonMissingPath('data.0.RevArbolData.RevArbol.OPNumeroIdentidad')
            ->assertJsonMissingPath('data.0.RevArbolData.RevArbol.TelefonoContacto')
            ->assertJsonMissingPath('data.0.RevArbolData.RevArbol.CorreoContacto');
    }

    public function test_v1_y_v2_devuelven_el_mismo_cuerpo_de_exito(): void
    {
        $this->withoutMiddleware(ValidateApiKey::class);
        config(['soap.servicios.principal.url' => 'https://ws.test/WSAppsRNP.asmx']);
        Http::fake(['ws.test/*' => Http::response(
            '<?xml version="1.0" encoding="utf-8"?>'
            . '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body>'
            . '<Qry_CertificadoNacimientoResponse xmlns="http://servicios.rnp.hn/"><Qry_CertificadoNacimientoResult>'
            . '<DNI>0801199012345</DNI><Certificado>UERG</Certificado>'
            . '</Qry_CertificadoNacimientoResult></Qry_CertificadoNacimientoResponse></soap:Body></soap:Envelope>'
        )]);

        $v1 = $this->getJson('/api/obtenerCertificadoNacimiento/0801199012345')->assertOk()->json();
        $v2 = $this->getJson('/api/v2/obtenerCertificadoNacimiento/0801199012345')->assertOk()->json();

        $this->assertSame(['message' => ['success' => ['Certificado Nacimiento']], 'data' => [['DNI' => '0801199012345', 'Certificado' => 'UERG']]], $v2);
        $this->assertSame($v1, $v2);
    }
}
