<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V2\InscripcionController;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Http\Middleware\ValidateApiKey;
use App\Services\Movil\SesionDispositivo;
use App\Services\Soap\RnpSoapClient;
use Illuminate\Http\JsonResponse;
use SimpleXMLElement;
use Tests\TestCase;

/**
 * Pruebas de aceptación de la guía RNP MÓVIL (sección 12) para 2A y 2B,
 * usando el bypass de apptest en lugar de Play Integrity / App Attest.
 */
class MovilSesionTest extends TestCase
{
    private static ?string $privada = null;
    private static ?string $publica = null;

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

        config([
            'cache.default' => 'array',
            'movil.jwt.privada' => self::$privada,
            'movil.jwt.publica' => self::$publica,
            'movil.jwt.iss' => 'app.rnp.hn',
            'movil.estricto.A' => true,
            'movil.version_minima' => '20.0.44',
            'movil.bypass' => ['habilitado' => true, 'secreto' => 'secreto-de-prueba', 'instalaciones' => ['inst-1', 'inst-2']],
        ]);
        $this->withoutMiddleware(ValidateApiKey::class);
    }

    private function datosSesion(string $inst = 'inst-1', string $version = '20.0.44'): array
    {
        return [
            'plataforma' => 'android',
            'desafio' => $this->getJson('/api/v2/dispositivo/desafio')->assertOk()->json('desafio'),
            'appVersion' => $version,
            'instalacionId' => $inst,
        ];
    }

    private function sesion(string $inst = 'inst-1'): string
    {
        return $this->postJson('/api/v2/dispositivo/sesion', $this->datosSesion($inst), ['X-Dev-Bypass' => 'secreto-de-prueba'])
            ->assertOk()->json('tokenSesion');
    }

    public function test_desafio_y_sesion_emiten_jwt_valido(): void
    {
        $payload = app(SesionDispositivo::class)->verificar($this->sesion());
        $this->assertSame('inst-1', $payload->sub);
        $this->assertSame('api-movil', $payload->aud);
    }

    public function test_desafio_es_de_un_solo_uso(): void
    {
        $datos = $this->datosSesion();
        $this->postJson('/api/v2/dispositivo/sesion', $datos, ['X-Dev-Bypass' => 'secreto-de-prueba'])->assertOk();
        $this->postJson('/api/v2/dispositivo/sesion', $datos, ['X-Dev-Bypass' => 'secreto-de-prueba'])
            ->assertStatus(400)->assertJsonPath('codigo', 'DESAFIO_INVALIDO');
    }

    public function test_sin_atestacion_ni_bypass_valido_no_hay_sesion(): void
    {
        $this->postJson('/api/v2/dispositivo/sesion', $this->datosSesion(), ['X-Dev-Bypass' => 'otro'])
            ->assertStatus(403)->assertJsonPath('codigo', 'ATESTACION_FALLIDA');
    }

    public function test_version_vieja_recibe_426(): void
    {
        $this->postJson('/api/v2/dispositivo/sesion', $this->datosSesion('inst-1', '19.0.0'), ['X-Dev-Bypass' => 'secreto-de-prueba'])
            ->assertStatus(426)->assertJsonPath('codigo', 'ACTUALIZAR_APP');
    }

    public function test_modo_estricto_exige_sesion_y_observacion_deja_pasar(): void
    {
        $this->getJson('/api/v2/certificadoNacimiento')->assertStatus(401)->assertJsonPath('codigo', 'SESION_REQUERIDA');

        config(['movil.estricto.A' => false]);
        // Pasa la sesión y falla en la capa siguiente (token de consulta).
        $this->getJson('/api/v2/certificadoNacimiento')->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_EXPIRADO');
    }

    public function test_sesion_revocada_es_invalida(): void
    {
        $token = $this->sesion();
        $sesiones = app(SesionDispositivo::class);
        $sesiones->revocar($sesiones->verificar($token)->jti);

        $this->getJson('/api/v2/certificadoNacimiento', ['Authorization' => "Bearer $token"])
            ->assertStatus(401)->assertJsonPath('codigo', 'SESION_INVALIDA');
    }

    public function test_encabezado_instalacion_distinto_al_jwt_es_invalido(): void
    {
        $this->getJson('/api/v2/certificadoNacimiento', ['Authorization' => 'Bearer ' . $this->sesion(), 'X-Instalacion-Id' => 'otra'])
            ->assertStatus(401)->assertJsonPath('codigo', 'SESION_INVALIDA');
    }

    public function test_flujo_token_por_escaneo_con_minimizacion(): void
    {
        $token = $this->sesion();
        $this->mock(RnpSoapClient::class, fn ($m) => $m->shouldReceive('call')->once()
            ->andReturn(new SimpleXMLElement('<r><DNI>0801199012345</DNI></r>')));

        $tokens = $this->postJson('/api/v2/token', [
            'valorEscaneado' => 'http://www.rnp.hn/valida/000568555',
            'tipo' => 'qr',
            'propositos' => ['certificado', 'arbol'],
        ], ['Authorization' => "Bearer $token"])->assertOk()->assertJsonPath('expiraEn', 600)->json('tokens');
        $this->assertArrayHasKey('certificado', $tokens);

        // El controlador de inscripciones no sale a la red en la prueba.
        $this->app->bind(InscripcionController::class, fn () => new class(app(RnpSoapClient::class)) extends InscripcionController {
            public function certificadoNacimiento(string $dni): JsonResponse
            {
                return ApiHelpers::success([[
                    'DNI' => $dni,
                    'Certificado' => 'PDF',
                    'Familia' => [['Nombre' => 'X', 'NumeroIdentidad' => '0801199099999']],
                ]], ['success' => ['ok']]);
            }
        });
        config(['movil.campos_v2.certificado' => ['conservar' => ['DNI', 'Familia'], 'quitar' => ['NumeroIdentidad']]]);
        $h = ['Authorization' => "Bearer $token", 'X-Token-Consulta' => $tokens['certificado']];

        $this->getJson('/api/v2/certificadoNacimiento', $h)->assertOk()
            ->assertJsonPath('data.0.DNI', '0801199012345')
            ->assertJsonMissingPath('data.0.Certificado')
            ->assertJsonMissingPath('data.0.Familia.0.NumeroIdentidad');

        $this->getJson('/api/v2/arbolGenNuclear', $h)->assertStatus(403)->assertJsonPath('codigo', 'PROPOSITO_INCORRECTO');

        $otro = $this->sesion('inst-2');
        $this->getJson('/api/v2/certificadoNacimiento', ['Authorization' => "Bearer $otro", 'X-Token-Consulta' => $tokens['certificado']])
            ->assertStatus(403)->assertJsonPath('codigo', 'TOKEN_INVALIDO');

        // Máximo 3 usos: ya se consumió uno.
        $this->getJson('/api/v2/certificadoNacimiento', $h)->assertOk();
        $this->getJson('/api/v2/certificadoNacimiento', $h)->assertOk();
        $this->getJson('/api/v2/certificadoNacimiento', $h)->assertStatus(401)->assertJsonPath('codigo', 'TOKEN_INVALIDO');
    }

    public function test_limite_de_peticiones_responde_429_con_contrato(): void
    {
        config(['movil.limites.desafio' => 2]);
        $this->getJson('/api/v2/dispositivo/desafio')->assertOk();
        $this->getJson('/api/v2/dispositivo/desafio')->assertOk();
        $this->getJson('/api/v2/dispositivo/desafio')->assertStatus(429)
            ->assertJsonPath('codigo', 'LIMITE_EXCEDIDO')->assertHeader('Retry-After');
    }
}
