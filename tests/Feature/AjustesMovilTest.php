<?php

namespace Tests\Feature;

use App\Services\Movil\AjustesMovil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Los ajustes guardados en el panel sobrescriben config('movil'); vacío = valor del .env. */
class AjustesMovilTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);
        Schema::create('settings', function ($table) {
            $table->id();
            $table->string('key');
            $table->text('value')->nullable();
        });
    }

    public function test_sobrescribe_solo_lo_que_no_esta_vacio(): void
    {
        config(['movil.estricto.A' => false, 'movil.limites.nivel-a' => [10, 30], 'movil.app_attest.team_id' => 'TEAM1', 'movil.app_attest.bundle_id' => 'hn.rnp.app']);
        DB::table('settings')->insert([
            ['key' => 'movil_estricto_a', 'value' => '1'],
            ['key' => 'movil_estricto_b', 'value' => ''],
            ['key' => 'movil_limite_a_inst', 'value' => '25'],
            ['key' => 'movil_exentos_sesion', 'value' => 'Kioskos, Web '],
            ['key' => 'movil_secrets_dir', 'value' => '/srv/secretos/'],
            ['key' => 'movil_jwt_publica', 'value' => '/otra/ruta.pub'],
            ['key' => 'movil_ios_bundle_id', 'value' => 'hn.rnp.movil'],
        ]);

        AjustesMovil::aplicar();

        $this->assertTrue(config('movil.estricto.A'));
        $this->assertFalse(config('movil.estricto.B'));
        $this->assertSame([25, 30], config('movil.limites.nivel-a'));
        $this->assertSame(['Kioskos', 'Web'], config('movil.exentos_sesion'));
        $this->assertSame('/srv/secretos/sesion.key', config('movil.jwt.privada'));
        $this->assertSame('/otra/ruta.pub', config('movil.jwt.publica'));
        $this->assertSame('TEAM1.hn.rnp.movil', config('movil.app_attest.app_id'));
    }

    public function test_sin_tabla_no_falla(): void
    {
        Schema::drop('settings');
        config(['movil.version_minima' => '1.2.3']);
        AjustesMovil::aplicar();
        $this->assertSame('1.2.3', config('movil.version_minima'));
    }
}
