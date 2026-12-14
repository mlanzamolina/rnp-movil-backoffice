<?php

namespace App\Repositories;

use App\DataTransferObjects\Wallet\BirthCertificateData;
use App\Exceptions\WalletPassException;
use App\Services\Soap\RnpSoapClient;
use App\Services\Soap\SoapRequestException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;
use Throwable;

/**
 * Implementación SOAP del repositorio de certificaciones de nacimiento.
 *
 * Usa la misma fuente oficial que ya alimenta al API web
 * (WSAppsRNP.asmx): Qry_CertificadoNacimiento para confirmar la
 * disponibilidad/GUID de la certificación y Qry_InscripcionNacimiento
 * para los datos del inscrito. Los datos nunca se inventan.
 */
class BirthCertificateRepository implements BirthCertificateRepositoryInterface
{
    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    public function findAvailableBirthCertificate(string $dni): ?BirthCertificateData
    {
        $certificado = $this->callSource('Qry_CertificadoNacimiento', $dni);

        $guid = trim((string) $certificado->GUID);

        if ($guid === '') {
            Log::info('Wallet: DNI sin certificación de nacimiento disponible.', [
                'stage' => 'data',
                'dni' => BirthCertificateData::maskDni($dni),
                'detalle_error' => $this->flattenError($certificado),
            ]);

            return null;
        }

        $inscripcion = $this->callSource('Qry_InscripcionNacimiento', $dni);

        $fullName = $this->extractFullName($inscripcion);

        if ($fullName === '') {
            Log::error('Wallet: la fuente no devolvió el nombre del inscrito.', [
                'stage' => 'data',
                'dni' => BirthCertificateData::maskDni($dni),
                'campos_recibidos' => array_keys((array) $inscripcion),
            ]);

            throw WalletPassException::incompleteData('nombre completo del inscrito');
        }

        return new BirthCertificateData(
            dni: $dni,
            guid: $guid,
            fullName: $fullName,
            birthDate: $this->extractBirthDate($inscripcion),
            issuedAt: Carbon::now('America/Tegucigalpa')->format('d-m-Y'),
            verificationUrl: $this->buildVerificationUrl($guid),
        );
    }

    /**
     * @throws WalletPassException
     */
    private function callSource(string $action, string $dni): SimpleXMLElement
    {
        try {
            return $this->soap->call($action, ['NumeroIdentidad' => $dni]);
        } catch (SoapRequestException $e) {
            Log::error('Wallet: fallo consultando la fuente oficial.', [
                'stage' => 'data',
                'accion' => $action,
                'dni' => BirthCertificateData::maskDni($dni),
                'error' => $e->getMessage(),
            ]);

            throw WalletPassException::dataSourceUnavailable($e);
        }
    }

    /**
     * Extracción defensiva del nombre completo: contempla las variantes
     * de campos que exponen los servicios del RNP (NombreCompleto,
     * Nombres/Apellidos, Primer/Segundo Nombre y Apellido).
     */
    private function extractFullName(SimpleXMLElement $inscripcion): string
    {
        foreach (['NombreCompleto', 'Nombre_Completo', 'NombreInscrito'] as $field) {
            $value = $this->collapse((string) $inscripcion->{$field});

            if ($value !== '') {
                return $value;
            }
        }

        $nombres = $this->collapse((string) $inscripcion->Nombres);

        if ($nombres === '') {
            $nombres = $this->collapse(
                (string) $inscripcion->PrimerNombre . ' ' . (string) $inscripcion->SegundoNombre
            );
        }

        $apellidos = $this->collapse((string) $inscripcion->Apellidos);

        if ($apellidos === '') {
            $apellidos = $this->collapse(
                (string) $inscripcion->PrimerApellido . ' ' . (string) $inscripcion->SegundoApellido
            );
        }

        return $this->collapse($nombres . ' ' . $apellidos);
    }

    /**
     * Fecha de nacimiento en formato legible para Honduras (d-m-Y),
     * o null si la fuente no la proporciona o no es interpretable.
     */
    private function extractBirthDate(SimpleXMLElement $inscripcion): ?string
    {
        foreach (['FechaDeNacimiento', 'FechaNacimiento'] as $field) {
            $raw = trim((string) $inscripcion->{$field});

            if ($raw === '') {
                continue;
            }

            try {
                return Carbon::parse($raw)->format('d-m-Y');
            } catch (Throwable) {
                Log::warning('Wallet: fecha de nacimiento no interpretable.', [
                    'stage' => 'data',
                    'campo' => $field,
                ]);
            }
        }

        return null;
    }

    /**
     * Construye la URL oficial de verificación del QR a partir de la
     * plantilla configurada. Nunca usa valores recibidos del cliente.
     */
    private function buildVerificationUrl(string $guid): string
    {
        $template = (string) config('wallet.validation_url_template');
        $encodedGuid = rawurlencode($guid);

        if (str_contains($template, '{guid}')) {
            return str_replace('{guid}', $encodedGuid, $template);
        }

        return rtrim($template, '/') . '/' . $encodedGuid;
    }

    /**
     * Resumen plano del DetalleError del WS para trazabilidad en logs.
     */
    private function flattenError(SimpleXMLElement $certificado): ?string
    {
        if (!isset($certificado->DetalleError)) {
            return null;
        }

        $texto = $this->collapse(
            strip_tags($certificado->DetalleError->asXML() ?: '')
        );

        return $texto !== '' ? mb_substr($texto, 0, 500, 'UTF-8') : null;
    }

    private function collapse(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}
