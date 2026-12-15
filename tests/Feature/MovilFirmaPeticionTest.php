<?php

namespace Tests\Feature;

use App\Http\Middleware\ValidateApiKey;
use App\Services\Movil\AppAttest;
use App\Services\Movil\FirmaPeticion;
use App\Services\Movil\PlayIntegrity;
use App\Services\Movil\SesionDispositivo;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Medida 2C: firma por petición. La sesión queda atada a una llave del teléfono y un token
 * copiado a otra herramienta no sirve sin ella.
 *
 * Los vectores de tests/Fixtures/firma-vectores.json son los mismos de la app
 * (services/security/__tests__/fixtures/firma-vectores.json).
 */
class MovilFirmaPeticionTest extends TestCase
{
    private const RUTA = '/api/v2/certificadoNacimiento';

    private static ?string $privada = null;
    private static ?string $publica = null;

    /** Llave "del teléfono". */
    private $llave;
    private string $llavePublicaB64;
    private string $llavePem;

    protected function setUp(): void
    {
        parent::setUp();

        if (self::$privada === null) {
            $par = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            openssl_pkey_export($par, $pem);
            self::$privada = tempnam(sys_get_temp_dir(), 'jwt');
            self::$publica = tempnam(sys_get_temp_dir(), 'jwt');
            file_put_contents(self::$privada, $pem);
            file_put_contents(self::$publica, openssl_pkey_get_details($par)['key']);
        }

        $this->llave = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $this->llavePem = openssl_pkey_get_details($this->llave)['key'];
        // Así la manda la app: SubjectPublicKeyInfo DER en base64 (el cuerpo del PEM, sin saltos).
        $this->llavePublicaB64 = preg_replace('/-----[^-]+-----|\s+/', '', $this->llavePem);

        config([
            'cache.default' => 'array',
            'movil.jwt.privada' => self::$privada,
            'movil.jwt.publica' => self::$publica,
            'movil.jwt.iss' => 'app.rnp.hn',
            'movil.estricto.A' => true,
            'movil.version_minima' => '20.0.44',
            'movil.firma' => ['exigir' => true, 'ventana_segundos' => 120],
            'movil.app_attest.app_id' => 'TEAM1.hn.rnp.app',
            'movil.bypass' => ['habilitado' => false, 'secreto' => null, 'instalaciones' => []],
        ]);
        $this->withoutMiddleware(ValidateApiKey::class);
    }

    private function crearSesionAndroid(?string $llavePublica): \Illuminate\Testing\TestResponse
    {
        $desafio = $this->getJson('/api/v2/dispositivo/desafio')->assertOk()->json('desafio');
        $this->mock(PlayIntegrity::class, fn ($m) => $m->shouldReceive('verificar')->once()
            ->with('token-de-google', $desafio, $llavePublica));

        return $this->postJson('/api/v2/dispositivo/sesion', [
            'plataforma' => 'android',
            'desafio' => $desafio,
            'appVersion' => '20.0.44',
            'instalacionId' => 'inst-1',
            'atestacion' => array_filter(['integrityToken' => 'token-de-google', 'llavePublica' => $llavePublica]),
        ]);
    }

    private function sesion(): string
    {
        return $this->crearSesionAndroid($this->llavePublicaB64)->assertOk()->json('tokenSesion');
    }

    /** Encabezados de una petición firmada como lo hace el Keystore de Android. */
    private function firmados(string $token, string $metodo, string $ruta, string $cuerpo = '', ?int $tiempo = null, string $consulta = ''): array
    {
        $tiempo ??= time();
        $texto = implode("\n", ['RNP1', $metodo, $ruta, $consulta, $tiempo, $cuerpo === '' ? '-' : hash('sha256', $cuerpo)]);
        openssl_sign($texto, $firma, $this->llave, OPENSSL_ALGO_SHA256);

        return ['Authorization' => "Bearer $token", 'X-Firma' => base64_encode($firma), 'X-Firma-Tiempo' => (string) $tiempo];
    }

    /** GET sin cuerpo, como lo manda la app (getJson de Laravel mete "[]" como cuerpo). */
    private function obtener(string $uri, array $encabezados): \Illuminate\Testing\TestResponse
    {
        return $this->get($uri, $encabezados + ['Accept' => 'application/json']);
    }

    public function test_texto_canonico_coincide_con_el_de_la_app(): void
    {
        $fixture = json_decode(file_get_contents(base_path('tests/Fixtures/firma-vectores.json')), true);
        $this->assertNotEmpty($fixture['vectores']);

        foreach ($fixture['vectores'] as $v) {
            $cuerpo = $v['body'];
            $request = Request::create($v['url'], strtoupper($v['method']), [], [], [], $cuerpo === null ? [] : ['CONTENT_TYPE' => 'application/json'], $cuerpo);
            // Request::create reescribe la consulta; el servidor real recibe la cruda.
            $request->server->set('QUERY_STRING', (string) parse_url($v['url'], PHP_URL_QUERY));

            $this->assertSame($v['canonica'], FirmaPeticion::canonica($request, (string) $fixture['tiempo']), $v['nombre']);
        }
    }

    public function test_la_sesion_queda_atada_a_la_llave_del_telefono(): void
    {
        $respuesta = $this->crearSesionAndroid($this->llavePublicaB64)->assertOk()
            ->assertJsonPath('firma', true);
        $this->assertEqualsWithDelta(time(), $respuesta->json('horaServidor'), 5);

        $payload = app(SesionDispositivo::class)->verificar($respuesta->json('tokenSesion'));
        $this->assertSame(1, $payload->fir);
        $this->assertSame($this->llavePem, $payload->llave);
    }

    public function test_peticion_firmada_pasa_y_token_copiado_sin_firma_no(): void
    {
        $token = $this->sesion();

        // Firmada: pasa la sesión y falla en la capa siguiente (token de consulta).
        $this->obtener(self::RUTA, $this->firmados($token, 'GET', self::RUTA))
            ->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');

        // El mismo token desde otra herramienta, sin la llave del teléfono.
        $this->obtener(self::RUTA, ['Authorization' => "Bearer $token"])
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_REQUERIDA');
    }

    public function test_firma_de_otra_ruta_de_otra_hora_o_de_otra_llave_no_sirve(): void
    {
        $token = $this->sesion();

        $this->obtener(self::RUTA, $this->firmados($token, 'GET', '/api/v2/arbolGenNuclear'))
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_INVALIDA');

        $this->obtener(self::RUTA, $this->firmados($token, 'GET', self::RUTA, '', time() - 600))
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_INVALIDA');

        $this->llave = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $this->obtener(self::RUTA, $this->firmados($token, 'GET', self::RUTA))
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_INVALIDA');
    }

    public function test_la_firma_cubre_el_cuerpo_y_la_consulta(): void
    {
        $token = $this->sesion();
        $datos = ['valorEscaneado' => 'x', 'tipo' => 'otro', 'propositos' => ['certificado']];
        $cuerpo = json_encode($datos);

        // Cuerpo firmado: pasa la firma y falla la validación del controlador.
        $this->postJson('/api/v2/token', $datos, $this->firmados($token, 'POST', '/api/v2/token', $cuerpo))
            ->assertStatus(400)->assertJsonPath('codigo', 'VALOR_NO_VALIDO');

        // Mismo encabezado con otro cuerpo.
        $this->postJson('/api/v2/token', ['tipo' => 'qr'] + $datos, $this->firmados($token, 'POST', '/api/v2/token', $cuerpo))
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_INVALIDA');

        // La consulta también va firmada, sin importar el orden ni cómo se codificó.
        $this->obtener(self::RUTA . '?b=2&a=x+y', $this->firmados($token, 'GET', self::RUTA, '', null, 'a=x%20y&b=2'))
            ->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
        $this->obtener(self::RUTA . '?a=otro', $this->firmados($token, 'GET', self::RUTA))
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_INVALIDA');
    }

    public function test_con_sesion_el_limite_es_por_telefono_y_no_por_ip(): void
    {
        config(['movil.limites.nivel-a' => [2, 3]]);
        $sesiones = app(SesionDispositivo::class);
        $a = $sesiones->emitir('telefono-a', 'android', '20.0.44', $this->llavePem)['tokenSesion'];
        $b = $sesiones->emitir('telefono-b', 'android', '20.0.44', $this->llavePem)['tokenSesion'];
        $consultar = fn (string $token) => $this->obtener(self::RUTA, $this->firmados($token, 'GET', self::RUTA));

        // Teléfono A agota su límite de 2 por minuto.
        $consultar($a)->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
        $consultar($a)->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
        $consultar($a)->assertStatus(429)->assertJsonPath('codigo', 'LIMITE_EXCEDIDO');

        // Teléfono B, desde la misma IP (misma oficina), tiene su propio límite; y entre los dos
        // ya pasaron del límite por IP (3), que con sesión no aplica.
        $consultar($b)->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
        $consultar($b)->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
        $consultar($b)->assertStatus(429);
    }

    public function test_el_limite_por_ip_viene_apagado(): void
    {
        // Detrás del balanceador todos llegan con la misma IP: por defecto no se limita por IP.
        $porDefecto = (require config_path('movil.php'))['limites'];
        $this->assertSame([0, 0, 0, 0, 0], [
            $porDefecto['nivel-a'][1], $porDefecto['nivel-b'][1], $porDefecto['nivel-c'][1], $porDefecto['desafio'], $porDefecto['sesion'][1],
        ]);

        config(['movil.limites.nivel-a' => [2, 0], 'movil.limites.desafio' => 0]);
        for ($i = 0; $i < 6; $i++) {
            $this->obtener(self::RUTA, [])->assertStatus(401);            // sin sesión: la rechaza `sesion`, no el límite
            $this->getJson('/api/v2/dispositivo/desafio')->assertOk();
        }
    }

    public function test_el_limite_por_ip_se_puede_encender(): void
    {
        config(['movil.limites.nivel-a' => [2, 3]]);

        // Sin token cuenta la IP, aunque cambie X-Instalacion-Id.
        foreach (['x1', 'x2', 'x3'] as $inventado) {
            $this->obtener(self::RUTA, ['X-Instalacion-Id' => $inventado])->assertStatus(401);
        }
        $this->obtener(self::RUTA, ['X-Instalacion-Id' => 'x4'])->assertStatus(429)->assertJsonPath('codigo', 'LIMITE_EXCEDIDO');
    }

    public function test_en_observacion_la_peticion_sin_firma_pasa(): void
    {
        $token = $this->sesion();
        config(['movil.firma.exigir' => false]);

        $this->obtener(self::RUTA, ['Authorization' => "Bearer $token"])
            ->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
    }

    public function test_exigiendo_firma_un_build_sin_llave_debe_actualizar(): void
    {
        $this->crearSesionAndroid(null)->assertStatus(426)->assertJsonPath('codigo', 'ACTUALIZAR_APP');
    }

    public function test_sin_exigir_firma_un_build_sin_llave_recibe_sesion_sin_firma(): void
    {
        config(['movil.firma.exigir' => false]);
        $token = $this->crearSesionAndroid(null)->assertOk()->assertJsonPath('firma', false)->json('tokenSesion');

        $this->obtener(self::RUTA, ['Authorization' => "Bearer $token"])
            ->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
    }

    public function test_llave_publica_que_no_es_p256_se_rechaza(): void
    {
        $this->assertNull(FirmaPeticion::pemDeLlavePublica(base64_encode(random_bytes(91))));
        $this->assertNull(FirmaPeticion::pemDeLlavePublica('no es base64'));
        $this->assertSame($this->llavePem, FirmaPeticion::pemDeLlavePublica($this->llavePublicaB64));

        $desafio = $this->getJson('/api/v2/dispositivo/desafio')->json('desafio');
        $this->mock(PlayIntegrity::class, fn ($m) => $m->shouldNotReceive('verificar'));
        $this->postJson('/api/v2/dispositivo/sesion', [
            'plataforma' => 'android',
            'desafio' => $desafio,
            'appVersion' => '20.0.44',
            'instalacionId' => 'inst-1',
            'atestacion' => ['integrityToken' => 'token-de-google', 'llavePublica' => base64_encode(random_bytes(91))],
        ])->assertStatus(403)->assertJsonPath('codigo', 'ATESTACION_FALLIDA');
    }

    public function test_ios_firma_cada_peticion_con_una_assertion_de_app_attest(): void
    {
        $token = app(SesionDispositivo::class)->emitir('inst-ios', 'ios', '20.0.44', $this->llavePem)['tokenSesion'];
        $tiempo = time();
        $texto = implode("\n", ['RNP1', 'GET', self::RUTA, '', $tiempo, '-']);

        $encabezados = fn (string $assertion) => [
            'Authorization' => "Bearer $token", 'X-Firma' => base64_encode($assertion), 'X-Firma-Tiempo' => (string) $tiempo,
        ];

        $this->obtener(self::RUTA, $encabezados($this->assertion($texto, 'TEAM1.hn.rnp.app')))
            ->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');

        // Assertion de otra app (rpIdHash distinto) o sobre otro texto.
        $this->obtener(self::RUTA, $encabezados($this->assertion($texto, 'OTRO.app')))
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_INVALIDA');
        $this->obtener(self::RUTA, $encabezados($this->assertion($texto . 'x', 'TEAM1.hn.rnp.app')))
            ->assertStatus(401)->assertJsonPath('codigo', 'FIRMA_INVALIDA');

        $this->assertFalse(app(AppAttest::class)->assertionValida($this->llavePem, 'no es cbor', $texto));
    }

    /** Assertion como la arma DCAppAttestService: CBOR { signature, authenticatorData }. */
    private function assertion(string $texto, string $appId): string
    {
        $authData = hash('sha256', $appId, true) . "\x00" . pack('N', 7);
        openssl_sign(hash('sha256', $authData . hash('sha256', $texto, true), true), $firma, $this->llave, OPENSSL_ALGO_SHA256);

        $bytes = fn (string $b) => (strlen($b) < 24 ? chr(0x40 + strlen($b)) : "\x58" . chr(strlen($b))) . $b;
        $textoCbor = fn (string $t) => chr(0x60 + strlen($t)) . $t;

        return "\xA2" . $textoCbor('signature') . $bytes($firma) . $textoCbor('authenticatorData') . $bytes($authData);
    }
}
