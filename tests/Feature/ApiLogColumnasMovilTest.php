<?php

namespace Tests\Feature;

use App\Http\Middleware\ValidateApiKey;
use App\Models\ApiLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

/**
 * En producción el DDL sobre apilogs lo ejecuta la DBA (objeto protegido). Mientras no existan
 * instalacion_id y sujeto_hash, la bitácora se guarda sin ellas en vez de perderse, y la
 * migración se puede repetir sin error.
 */
class ApiLogColumnasMovilTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);

        Schema::create('parametros', function ($table) {
            $table->id();
            $table->string('nombre');
            $table->string('valor');
            $table->timestamps();
        });
        // apilogs como está hoy en producción: sin las dos columnas nuevas.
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

    private function registrar(): ?ApiLog
    {
        $middleware = new ValidateApiKey();
        $metodo = new ReflectionMethod($middleware, 'registerLog');
        $metodo->setAccessible(true);

        $uuid = (string) Str::uuid();
        $request = Request::create('/api/obtenerCiudadano/0801199912345', 'GET', [], [], [], ['HTTP_X_INSTALACION_ID' => 'inst-9']);
        $metodo->invoke($middleware, $request, 'llave-de-prueba', 'Acceso autorizado', 'success', 200, $uuid, microtime(true), '{}');

        return ApiLog::where('uuid', $uuid)->first();
    }

    private function migracion(): object
    {
        return require database_path('migrations/2026_09_29_000001_add_movil_columns_to_apilogs_table.php');
    }

    public function test_sin_las_columnas_nuevas_la_bitacora_se_guarda_igual(): void
    {
        $this->assertFalse(ValidateApiKey::columnasMovil());

        $fila = $this->registrar();
        $this->assertNotNull($fila, 'La petición debe quedar registrada aunque falten las columnas');
        $this->assertSame(200, (int) $fila->http_status);
    }

    public function test_con_las_columnas_se_guardan_instalacion_y_sujeto(): void
    {
        $this->migracion()->up();
        Cache::forget('apilogs_columnas_movil');
        $this->assertTrue(ValidateApiKey::columnasMovil());

        $fila = $this->registrar();
        $this->assertSame('inst-9', $fila->instalacion_id);
    }

    public function test_la_migracion_se_puede_repetir(): void
    {
        $this->migracion()->up();
        $this->assertTrue(Schema::hasColumns('apilogs', ['instalacion_id', 'sujeto_hash']));
        $this->assertTrue(Schema::hasIndex('apilogs', 'apilogs_instalacion_id_index'));

        // Segunda vez (o después de que la DBA lo haya hecho a mano): no falla ni duplica nada.
        $this->migracion()->up();
        $this->assertTrue(Schema::hasIndex('apilogs', 'apilogs_instalacion_id_index'));
    }

    public function test_si_la_dba_ya_creo_solo_las_columnas_la_migracion_agrega_el_indice(): void
    {
        Schema::table('apilogs', function ($table) {
            $table->string('instalacion_id', 64)->nullable();
            $table->string('sujeto_hash', 32)->nullable();
        });

        $this->migracion()->up();
        $this->assertTrue(Schema::hasIndex('apilogs', 'apilogs_instalacion_id_index'));
    }
}
