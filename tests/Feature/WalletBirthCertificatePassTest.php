<?php

namespace Tests\Feature;

use App\Exceptions\WalletPassException;
use App\Http\Middleware\ValidateApiKey;
use App\Services\Wallet\WalletPassService;
use Tests\TestCase;

/**
 * Test de contrato HTTP del endpoint de pases Wallet (PDF §13).
 *
 * WalletPassService se mockea: aquí se valida el contrato del endpoint
 * (validación de DNI, envelope, códigos de error, headers), no la
 * generación de pases. El middleware X-API-KEY se omite para no
 * depender de la base de datos (su convención 401/403 ya está en uso
 * por el resto del API).
 */
class WalletBirthCertificatePassTest extends TestCase
{
    private const ENDPOINT = '/api/obtenerPaseWalletNacimiento/';
    private const DNI_VALIDO = '0801199012345';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateApiKey::class);
    }

    public function test_dni_corto_retorna_400_con_mensaje(): void
    {
        // Sin expectativas: la validación responde antes de usar el servicio,
        // pero la inyección por método requiere que el binding resuelva.
        $this->mock(WalletPassService::class);

        $this->getJson(self::ENDPOINT . '123')
            ->assertStatus(400)
            ->assertExactJson(['data' => [], 'message' => 'DNI mal formado']);
    }

    public function test_dni_con_letras_retorna_400(): void
    {
        $this->mock(WalletPassService::class);

        $this->getJson(self::ENDPOINT . '08011990ABCDE')
            ->assertStatus(400)
            ->assertExactJson(['data' => [], 'message' => 'DNI mal formado']);
    }

    public function test_dni_sin_certificacion_retorna_404_con_data_vacia(): void
    {
        $this->mock(WalletPassService::class)
            ->shouldReceive('birthCertificatePass')
            ->once()
            ->with(self::DNI_VALIDO)
            ->andReturnNull();

        $this->getJson(self::ENDPOINT . self::DNI_VALIDO)
            ->assertStatus(404)
            ->assertExactJson(['data' => []]);
    }

    public function test_respuesta_200_mantiene_contrato_minimo_y_no_store(): void
    {
        $this->mock(WalletPassService::class)
            ->shouldReceive('birthCertificatePass')
            ->once()
            ->with(self::DNI_VALIDO)
            ->andReturn([
                'apple' => 'PKPASS_BASE64',
                'google' => 'https://pay.google.com/gp/v/save/jwt-firmado',
            ]);

        $response = $this->getJson(self::ENDPOINT . self::DNI_VALIDO);

        $response->assertOk()
            ->assertJsonPath('data.0.PaseApple', 'PKPASS_BASE64')
            ->assertJsonPath('data.0.PaseGoogle', 'https://pay.google.com/gp/v/save/jwt-firmado');

        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control'),
        );
    }

    public function test_plataforma_deshabilitada_devuelve_campo_vacio_no_ausente(): void
    {
        $this->mock(WalletPassService::class)
            ->shouldReceive('birthCertificatePass')
            ->once()
            ->andReturn([
                'apple' => null,
                'google' => 'https://pay.google.com/gp/v/save/jwt-firmado',
            ]);

        $this->getJson(self::ENDPOINT . self::DNI_VALIDO)
            ->assertOk()
            ->assertJsonPath('data.0.PaseApple', '')
            ->assertJsonPath('data.0.PaseGoogle', 'https://pay.google.com/gp/v/save/jwt-firmado');
    }

    public function test_fuente_de_datos_caida_retorna_502_sin_detalle_interno(): void
    {
        $this->mock(WalletPassService::class)
            ->shouldReceive('birthCertificatePass')
            ->once()
            ->andThrow(WalletPassException::dataSourceUnavailable());

        $this->getJson(self::ENDPOINT . self::DNI_VALIDO)
            ->assertStatus(502)
            ->assertExactJson(['data' => [], 'message' => 'No se pudo generar el pase']);
    }

    public function test_error_inesperado_retorna_500_generico(): void
    {
        $this->mock(WalletPassService::class)
            ->shouldReceive('birthCertificatePass')
            ->once()
            ->andThrow(new \RuntimeException('detalle interno que no debe filtrarse'));

        $this->getJson(self::ENDPOINT . self::DNI_VALIDO)
            ->assertStatus(500)
            ->assertExactJson(['data' => [], 'message' => 'No se pudo generar el pase']);
    }
}
