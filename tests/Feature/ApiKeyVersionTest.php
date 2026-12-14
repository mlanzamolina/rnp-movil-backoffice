<?php

namespace Tests\Feature;

use App\Http\Middleware\ValidateApiKey;
use App\Models\ApiKey;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Cada API key pertenece a una versión (api_keys.version): una llave v2 no sirve en
 * rutas v1 y viceversa. Se ejercita el middleware directamente con SQLite en memoria.
 */
class ApiKeyVersionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);

        Schema::create('parametros', function ($table) {
            $table->id();
            $table->string('nombre');
            $table->string('valor');
            $table->timestamps();
        });

        Schema::create('api_keys', function ($table) {
            $table->id();
            $table->string('api_key');
            $table->string('app_name')->nullable();
            $table->string('version', 2)->default('v1');
            $table->integer('status')->default(1);
            $table->json('permissions')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /** Llama al middleware con una llave de $versionLlave contra $uri (ruta nombrada $ruta y permitida). */
    private function llamar(string $versionLlave, string $uri, string $ruta, bool $sinVencimiento = false)
    {
        ApiKey::create([
            'api_key' => 'llave-prueba',
            'app_name' => 'prueba',
            'version' => $versionLlave,
            'permissions' => [$ruta],
            'expires_at' => $sinVencimiento ? null : now()->addDay(),
        ]);

        $request = Request::create($uri, 'GET', [], [], [], ['HTTP_X_API_KEY' => 'llave-prueba']);
        $request->setRouteResolver(fn () => (new Route('GET', ltrim($uri, '/'), []))->name($ruta));

        return (new ValidateApiKey)->handle($request, fn () => response()->json(['ok' => true]));
    }

    public function test_llave_v2_es_rechazada_en_v1(): void
    {
        $respuesta = $this->llamar('v2', '/api/category', 'category');

        $this->assertSame(403, $respuesta->getStatusCode());
        $this->assertSame('API Key no habilitada para la API v1', $respuesta->getData(true)['error']);
    }

    public function test_llave_v1_es_rechazada_en_v2(): void
    {
        $respuesta = $this->llamar('v1', '/api/v2/token', 'v2.token');

        $this->assertSame(403, $respuesta->getStatusCode());
        $this->assertSame('PERMISO_DENEGADO', $respuesta->getData(true)['codigo']);
    }

    public function test_llave_v2_pasa_en_v2(): void
    {
        $respuesta = $this->llamar('v2', '/api/v2/token', 'v2.token');

        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertTrue($respuesta->getData(true)['ok']);
    }

    public function test_llave_sin_vencimiento_pasa(): void
    {
        $respuesta = $this->llamar('v2', '/api/v2/token', 'v2.token', sinVencimiento: true);

        $this->assertSame(200, $respuesta->getStatusCode());
    }
}
