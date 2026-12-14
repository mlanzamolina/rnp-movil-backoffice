<?php

namespace Tests\Unit\Wallet;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use PHPUnit\Framework\TestCase;

/**
 * DTO de la certificación: derivación del serial (apto para
 * serialNumber/objectId/nombre de archivo) y enmascaramiento del DNI.
 */
class BirthCertificateDataTest extends TestCase
{
    private function dto(string $guid = 'GUID-001'): BirthCertificateData
    {
        return new BirthCertificateData(
            dni: '0801199012345',
            guid: $guid,
            fullName: 'MARÍA JOSÉ PÉREZ LÓPEZ',
            birthDate: '15-05-1990',
            issuedAt: '13-07-2026',
            verificationUrl: 'https://app.rnp.hn/valida/GUID-001',
        );
    }

    public function test_serial_solo_contiene_caracteres_seguros(): void
    {
        $serial = $this->dto('GUID ÑÁÉ/..\\001')->serial();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_.\-]+$/', $serial);
    }

    public function test_serial_conserva_guid_limpio_tal_cual(): void
    {
        $this->assertSame('GUID-001', $this->dto()->serial());
    }

    public function test_masked_dni_solo_expone_ultimos_cuatro_digitos(): void
    {
        $masked = $this->dto()->maskedDni();

        $this->assertSame('*********2345', $masked);
        $this->assertStringNotContainsString('080119901', $masked);
    }

    public function test_mask_dni_estatico_coincide_con_el_de_instancia(): void
    {
        $this->assertSame(
            $this->dto()->maskedDni(),
            BirthCertificateData::maskDni('0801199012345'),
        );
    }
}
