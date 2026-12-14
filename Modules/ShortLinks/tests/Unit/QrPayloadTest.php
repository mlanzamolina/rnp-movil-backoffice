<?php

namespace Modules\ShortLinks\Tests\Unit;

use Modules\ShortLinks\Models\Qr;
use PHPUnit\Framework\TestCase;

/** Sin BD. Ejecutar: vendor/bin/phpunit Modules/ShortLinks/tests/Unit/QrPayloadTest.php */
class QrPayloadTest extends TestCase
{
    private function payload(string $type, array $data): string
    {
        return (new Qr(['type' => $type, 'data' => $data]))->payload();
    }

    public function test_contenido_de_los_qr(): void
    {
        $this->assertSame('WIFI:T:WPA;S:Red\;RNP;P:cla\:ve;;', $this->payload('wifi', ['ssid' => 'Red;RNP', 'password' => 'cla:ve', 'encryption' => 'WPA']));
        $this->assertSame('SMSTO:+50499999999:Hola', $this->payload('sms', ['phone' => '+50499999999', 'message' => 'Hola']));
        $this->assertSame('mailto:info@rnp.hn?subject=Cita%20DNI', $this->payload('email', ['email' => 'info@rnp.hn', 'subject' => 'Cita DNI', 'body' => '']));

        $vcard = $this->payload('vcard', ['first_name' => 'Ana', 'last_name' => 'Pérez, López', 'mobile' => '9999-9999']);
        $this->assertStringContainsString('N:Pérez\, López;Ana;;;', $vcard);
        $this->assertStringContainsString('TEL;TYPE=CELL:9999-9999', $vcard);
        $this->assertStringNotContainsString('ORG:', $vcard); // los campos vacíos no se incluyen

        $this->assertStringContainsString('DTSTART:20261101T090000', $this->payload('event', ['title' => 'Feria', 'start' => '2026-11-01T09:00']));
        $this->assertSame('https://wa.me/50499999999?text=Hola%20RNP', Qr::target('whatsapp', ['phone' => '+504 9999 9999', 'message' => 'Hola RNP'])['url']);
    }
}
