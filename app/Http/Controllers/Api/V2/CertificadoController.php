<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\RnpSoapClient;
use Illuminate\Http\JsonResponse;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use SimpleXMLElement;

/** Validación de certificados por el código del QR impreso (nivel C). */
class CertificadoController extends Controller
{
    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    /** PDF del certificado (Base64) con la marca de agua institucional. */
    public function validar(string $guid): JsonResponse
    {
        $xml = $this->consultar($guid);

        $pdf = trim((string) $xml->Certificado);
        if ($pdf === '') {
            throw new ApiException('SIN_CERTIFICADO', 'No se encontró el PDF en la respuesta.', 404);
        }

        return ApiHelpers::exito([[
            'Certificado' => $this->marcarAgua($pdf),
            'GUID' => (string) $xml->GUID,
            'DetalleError' => $xml->DetalleError,
        ]], 'Validar Nacimiento');
    }

    /** PDF original tal como lo entrega el RNP, sin marca. */
    public function validarOriginal(string $guid): JsonResponse
    {
        return ApiHelpers::exito([$this->consultar($guid)], 'Validar Certificado');
    }

    private function consultar(string $guid): SimpleXMLElement
    {
        return $this->soap->call('Qry_ValidarCertificado', [
            'codigoQR' => 'http://qr.rnp.hn/validarcertificados.aspx?id=' . $guid,
        ]);
    }

    /** Superpone la marca de agua centrada en cada página. Archivos temporales únicos por petición. */
    private function marcarAgua(string $pdfBase64): string
    {
        $origen = tempnam(storage_path('app'), 'cert_');
        $destino = tempnam(storage_path('app'), 'cert_');

        try {
            file_put_contents($origen, base64_decode($pdfBase64));

            $mpdf = new Mpdf(['tempDir' => storage_path('app/mpdf_tmp')]);
            $paginas = $mpdf->SetSourceFile($origen);
            $marca = public_path('images/MarcaAgua_ActaRNP.png');

            for ($i = 1; $i <= $paginas; $i++) {
                $mpdf->UseTemplate($mpdf->ImportPage($i));

                $lado = $mpdf->w * 0.6; // 60 % del ancho de página, proporcional
                $mpdf->Image($marca, ($mpdf->w - $lado) / 2, ($mpdf->h - $lado) / 2, $lado, $lado, 'png', '', true, false, 0.15, 'C');

                if ($i < $paginas) {
                    $mpdf->AddPage();
                }
            }

            $mpdf->Output($destino, Destination::FILE);

            return base64_encode(file_get_contents($destino));
        } finally {
            @unlink($origen);
            @unlink($destino);
        }
    }
}
