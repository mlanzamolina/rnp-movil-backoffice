<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use App\Services\Soap\RnpSoapClient;
use App\Services\Soap\SoapRequestException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * RnpSoapClient es el único punto SOAP → REST. Nunca sale a la red en pruebas:
 * Http::fake() simula los .asmx del RNP.
 */
class RnpSoapClientTest extends TestCase
{
    private const OK = '<?xml version="1.0" encoding="utf-8"?>'
        . '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">'
        . '<soap:Body><Qry_FotoInscritoResponse xmlns="http://servicios.rnp.hn/">'
        . '<Qry_FotoInscritoResult><Foto>QUJD</Foto></Qry_FotoInscritoResult>'
        . '</Qry_FotoInscritoResponse></soap:Body></soap:Envelope>';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'soap.credenciales' => ['CodigoInstitucion' => 'INST', 'CodigoSeguridad' => 'SEG&', 'UsuarioInstitucion' => 'USR'],
            'soap.timeout' => 5,
            'soap.servicios.principal.url' => 'https://ws.test/WSAppsRNP.asmx',
            'soap.servicios.kiosko.url' => 'https://ws.test/WSkioskos.asmx',
            'soap.servicios.huella.url' => 'https://ws.test/mbss.asmx',
            'soap.servicios.barrios.url' => null,
        ]);
    }

    private function cliente(): RnpSoapClient
    {
        return new RnpSoapClient(config('soap'));
    }

    public function test_arma_envelope_1_2_con_credenciales_al_final_y_escapa_el_xml(): void
    {
        Http::fake(['ws.test/*' => Http::response(self::OK)]);

        $result = $this->cliente()->call('Qry_FotoInscrito', ['NumeroIdentidad' => '0801<script>']);

        $this->assertSame('QUJD', (string) $result->Foto);
        Http::assertSent(function (Request $r) {
            $body = $r->body();

            return $r->url() === 'https://ws.test/WSAppsRNP.asmx'
                && $r->hasHeader('SOAPAction', '"http://servicios.rnp.hn/Qry_FotoInscrito"')
                && str_contains($r->header('Content-Type')[0], 'text/xml')
                && str_contains($body, 'xmlns:soap="http://www.w3.org/2003/05/soap-envelope"')
                && str_contains($body, '<NumeroIdentidad>0801&lt;script&gt;</NumeroIdentidad>')
                && str_contains($body, '<CodigoSeguridad>SEG&amp;</CodigoSeguridad>')
                && strpos($body, '<NumeroIdentidad>') < strpos($body, '<CodigoInstitucion>');
        });
    }

    public function test_kiosko_usa_envelope_1_1_y_huella_va_sin_credenciales(): void
    {
        Http::fake(['ws.test/*' => Http::response(self::OK)]);

        $this->cliente()->call('Qry_FotoInscrito', ['NumeroIdentidad' => '1'], 'kiosko');
        $this->cliente()->call('Qry_FotoInscrito', ['identity_number' => '1'], 'huella');

        Http::assertSent(fn (Request $r) => $r->url() === 'https://ws.test/WSkioskos.asmx'
            && str_contains($r->body(), 'xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"')
            && str_contains($r->body(), '<CodigoInstitucion>INST</CodigoInstitucion>'));
        Http::assertSent(fn (Request $r) => $r->url() === 'https://ws.test/mbss.asmx'
            && str_contains($r->body(), '<Qry_FotoInscrito xmlns="http://honduras.rnp.gob/">')
            && !str_contains($r->body(), 'CodigoInstitucion'));
    }

    public function test_respuesta_html_o_vacia_lanza_excepcion_controlada(): void
    {
        Http::fake(['ws.test/*' => Http::sequence()
            ->push("<html>\n<body><font face=\"Arial\" size=2>Server Error</font></body></html>")
            ->push('')]);

        foreach ([1, 2] as $intento) {
            try {
                $this->cliente()->call('Qry_FotoInscrito');
                $this->fail("Intento {$intento} debió lanzar SoapRequestException");
            } catch (SoapRequestException $e) {
                $this->assertSame('Qry_FotoInscrito', $e->accion);
                $this->assertSame('El servicio Qry_FotoInscrito no está disponible en este momento.', $e->mensajeCliente());
            }
        }
    }

    public function test_fault_soap_y_http_500_lanzan_excepcion(): void
    {
        $fault = '<?xml version="1.0" encoding="utf-8"?>'
            . '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">'
            . '<soap:Body><soap:Fault><faultstring>fallo interno</faultstring></soap:Fault></soap:Body>'
            . '</soap:Envelope>';
        Http::fake(['ws.test/*' => Http::sequence()->push($fault, 200)->push('<html>error</html>', 500)]);

        try {
            $this->cliente()->call('Qry_FotoInscrito');
            $this->fail('Fault debió lanzar');
        } catch (SoapRequestException $e) {
            $this->assertStringContainsString('fallo interno', $e->getMessage());
        }

        $this->expectException(SoapRequestException::class);
        $this->expectExceptionMessage('HTTP 500');
        $this->cliente()->call('Qry_FotoInscrito');
    }

    public function test_sin_conexion_y_servicio_sin_url_lanzan_excepcion(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        try {
            $this->cliente()->call('Qry_FotoInscrito');
            $this->fail('Debió lanzar');
        } catch (SoapRequestException $e) {
            $this->assertStringContainsString('timeout', $e->getMessage());
        }

        $this->expectException(SoapRequestException::class);
        $this->expectExceptionMessage("'barrios'");
        $this->cliente()->call('Lst_Obtener_Barrios', [], 'barrios');
    }

    public function test_los_errores_se_responden_segun_la_version_de_la_api(): void
    {
        Route::get('api/v2/_prueba/soap', fn () => throw new SoapRequestException('detalle', 'Qry_X'));
        Route::get('api/_prueba/soap', fn () => throw new SoapRequestException('detalle', 'Qry_X'));
        Route::get('api/v2/_prueba/negocio', fn () => throw new ApiException('NO_ENCONTRADO', 'No existe.', 404));
        Route::get('api/_prueba/negocio', fn () => throw new ApiException('NO_ENCONTRADO', 'No existe.', 404));
        Route::post('api/v2/_prueba/valida', fn (\Illuminate\Http\Request $r) => $r->validate(['dni' => 'required']));
        Route::post('api/_prueba/valida', fn (\Illuminate\Http\Request $r) => $r->validate(['dni' => 'required']));

        $this->getJson('api/v2/_prueba/soap')->assertStatus(502)
            ->assertExactJson(['codigo' => 'SERVICIO_NO_DISPONIBLE', 'mensaje' => 'El servicio Qry_X no está disponible en este momento.']);
        $this->getJson('api/_prueba/soap')->assertStatus(500)
            ->assertExactJson(['error' => 'El servicio Qry_X no está disponible en este momento.']);

        $this->getJson('api/v2/_prueba/negocio')->assertStatus(404)
            ->assertExactJson(['codigo' => 'NO_ENCONTRADO', 'mensaje' => 'No existe.']);
        $this->getJson('api/_prueba/negocio')->assertStatus(422)
            ->assertExactJson(['data' => null, 'message' => ['error' => ['No existe.']]]);

        $this->postJson('api/v2/_prueba/valida')->assertStatus(400)->assertJsonPath('codigo', 'SOLICITUD_INVALIDA');
        $this->postJson('api/_prueba/valida')->assertStatus(422)->assertJsonStructure(['data', 'message' => ['error']]);
    }
}
