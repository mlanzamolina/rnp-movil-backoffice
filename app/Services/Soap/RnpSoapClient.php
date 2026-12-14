<?php

namespace App\Services\Soap;

use SimpleXMLElement;

/**
 * Cliente del web service SOAP institucional del RNP (WSAppsRNP.asmx).
 *
 * Centraliza el patrón makeSoapRequest/parseSoapResponse usado por los
 * controllers del API, como clase inyectable y configurada desde
 * config('wallet.soap'). Usa el estilo de envelope "I" (SOAP 1.2) que
 * emplea el resto del sistema contra wsRNP_I.
 */
class RnpSoapClient
{
    public function __construct(
        private readonly string $endpoint,
        private readonly string $codigoInstitucion,
        private readonly string $codigoSeguridad,
        private readonly string $usuarioInstitucion,
        private readonly int $timeout = 20,
    ) {
    }

    /**
     * Invoca una acción del WS y devuelve el nodo {Accion}Result.
     *
     * Las credenciales institucionales se anexan automáticamente a cada
     * solicitud, igual que en los controllers existentes.
     *
     * @param array<string, string|int> $params Parámetros propios de la acción.
     *
     * @throws SoapRequestException Si falla el transporte o el parseo.
     */
    public function call(string $action, array $params = []): SimpleXMLElement
    {
        $xmlParams = '';
        foreach ($params as $tag => $value) {
            $xmlParams .= '<' . $tag . '>' . htmlspecialchars((string) $value, ENT_XML1) . '</' . $tag . '>';
        }

        $xmlBody = '<' . $action . ' xmlns="http://servicios.rnp.hn/">'
            . $xmlParams
            . '<CodigoInstitucion>' . htmlspecialchars($this->codigoInstitucion, ENT_XML1) . '</CodigoInstitucion>'
            . '<CodigoSeguridad>' . htmlspecialchars($this->codigoSeguridad, ENT_XML1) . '</CodigoSeguridad>'
            . '<UsuarioInstitucion>' . htmlspecialchars($this->usuarioInstitucion, ENT_XML1) . '</UsuarioInstitucion>'
            . '</' . $action . '>';

        $envelope = '
            <Envelope xmlns="http://www.w3.org/2003/05/soap-envelope">
                <Body>' . $xmlBody . '</Body>
            </Envelope>';

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $this->endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $envelope,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=utf-8',
                'SOAPAction: "http://servicios.rnp.hn/' . $action . '"',
            ],
        ]);

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error = curl_error($curl);
            curl_close($curl);

            throw new SoapRequestException("Error CURL invocando {$action}: {$error}");
        }

        $httpCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($httpCode >= 400) {
            throw new SoapRequestException("El WS respondió HTTP {$httpCode} para {$action}");
        }

        return $this->parseResponse((string) $response, $action);
    }

    /**
     * @throws SoapRequestException
     */
    private function parseResponse(string $response, string $action): SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($response);

            if ($xml === false) {
                throw new SoapRequestException("Respuesta XML inválida para {$action}");
            }

            $namespaces = $xml->getNamespaces(true);

            if (!isset($namespaces['soap'])) {
                throw new SoapRequestException("Envelope SOAP inesperado para {$action}");
            }

            $body = $xml->children($namespaces['soap'])->Body;
            $responseBody = $body->children($namespaces[''] ?? '')->{$action . 'Response'};
            $result = $responseBody->{$action . 'Result'};

            if (!($result instanceof SimpleXMLElement) || $result->getName() === '') {
                throw new SoapRequestException("La respuesta no contiene {$action}Result");
            }

            return $result;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
