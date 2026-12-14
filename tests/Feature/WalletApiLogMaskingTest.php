<?php

namespace Tests\Feature;

use App\Http\Middleware\ValidateApiKey;
use App\Models\ApiLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Enmascaramiento de la bitácora ApiLog para las rutas Wallet (FASE 9):
 * nunca se registra el .pkpass Base64, el JWT de Google ni el DNI
 * completo en el endpoint. Usa SQLite en memoria para no depender de
 * la base institucional.
 */
class WalletApiLogMaskingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        Schema::create('parametros', function ($table) {
            $table->id();
            $table->string('nombre');
            $table->string('valor');
            $table->timestamps();
        });

        Schema::create('apilogs', function ($table) {
            $table->id();
            $table->string('uuid');
            $table->string('ip_address')->nullable();
            $table->string('method')->nullable();
            $table->text('endpoint')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('headers')->nullable();
            $table->string('service_name')->nullable();
            $table->string('api_key')->nullable();
            $table->string('instalacion_id')->nullable();
            $table->string('sujeto_hash')->nullable();
            $table->text('request_body')->nullable();
            $table->text('response_body')->nullable();
            $table->text('message')->nullable();
            $table->string('status')->nullable();
            $table->integer('http_status')->nullable();
            $table->decimal('execution_time_ms', 12, 2)->nullable();
            $table->timestamps();
        });

        DB::table('parametros')->insert(['nombre' => 'RegistrarLogs', 'valor' => '1']);
    }

    private function registerLog(string $path, ?string $responseBody): ApiLog
    {
        $middleware = new ValidateApiKey();
        $method = new ReflectionMethod($middleware, 'registerLog');
        $method->setAccessible(true);

        $uuid = (string) Str::uuid();
        $request = Request::create($path, 'GET');

        $method->invoke(
            $middleware,
            $request,
            'api-key-de-prueba',
            'Acceso autorizado',
            'success',
            200,
            $uuid,
            microtime(true),
            $responseBody,
        );

        return ApiLog::where('uuid', $uuid)->firstOrFail();
    }

    public function test_no_registra_base64_ni_jwt_y_enmascara_el_dni_del_endpoint(): void
    {
        $respuesta = json_encode([
            'data' => [[
                'PaseApple' => str_repeat('QkFTRTY0', 500),
                'PaseGoogle' => 'https://pay.google.com/gp/v/save/eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.CLAIMS.FIRMA',
            ]],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $log = $this->registerLog('/api/obtenerPaseWalletNacimiento/0801199012345', $respuesta);

        $this->assertSame('api/obtenerPaseWalletNacimiento/*********2345', $log->endpoint);
        $this->assertSame('{"data":[{"PaseApple":"[oculto]","PaseGoogle":"[oculto]"}]}', $log->response_body);
        $this->assertStringNotContainsString('QkFTRTY0', (string) $log->response_body);
        $this->assertStringNotContainsString('eyJ0eXAi', (string) $log->response_body);
    }

    public function test_la_descarga_de_pkpass_no_registra_el_cuerpo_binario(): void
    {
        $log = $this->registerLog('/api/wallet/pkpass/BIRTH-GUID-001.pkpass', "PK\x03\x04contenido-binario");

        $this->assertSame('{}', $log->response_body);
    }

    public function test_otras_rutas_se_registran_sin_cambios(): void
    {
        $log = $this->registerLog('/api/obtenerGenero/1', '{"data":[{"Genero":"M"}]}');

        $this->assertSame('api/obtenerGenero/1', $log->endpoint);
        $this->assertSame('{"data":[{"Genero":"M"}]}', $log->response_body);
    }

    public function test_oculta_key_tokens_y_dni_en_encabezados_y_cuerpos(): void
    {
        $middleware = new ValidateApiKey();
        $method = new ReflectionMethod($middleware, 'registerLog');
        $method->setAccessible(true);
        $uuid = (string) Str::uuid();
        $request = Request::create('/api/v2/token', 'POST', [
            'valorEscaneado' => 'http://www.rnp.hn/valida/0801199012345',
            'atestacion' => ['integrityToken' => 'secreto'],
        ], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer jwt-secreto',
            'HTTP_X_API_KEY' => 'api-key-de-prueba',
            'HTTP_X_INSTALACION_ID' => 'inst-1',
        ]);
        $request->attributes->set('api_key_app', 'RNP Movil');
        $request->attributes->set('dni', '0801199012345');

        $method->invoke($middleware, $request, 'api-key-de-prueba', 'Acceso autorizado', 'success', 200, $uuid, microtime(true),
            json_encode(['tokens' => ['certificado' => 'opaco'], 'expiraEn' => 600]));
        $log = ApiLog::where('uuid', $uuid)->firstOrFail();
        $crudo = json_encode($log->getAttributes());

        $this->assertStringNotContainsString('jwt-secreto', $crudo);
        $this->assertStringNotContainsString('api-key-de-prueba', $crudo);
        $this->assertStringNotContainsString('opaco', $crudo);
        $this->assertStringNotContainsString('secreto', $crudo);
        $this->assertStringNotContainsString('0801199012345', $crudo);
        $this->assertStringContainsString('*********2345', $crudo);
        $this->assertStringStartsWith('RNP Movil#', $log->api_key);
        $this->assertSame('inst-1', $log->instalacion_id);
        $this->assertSame(substr(hash('sha256', '0801199012345'), 0, 32), $log->sujeto_hash);
    }
}
