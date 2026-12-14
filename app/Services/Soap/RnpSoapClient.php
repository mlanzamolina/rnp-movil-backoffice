<?php

namespace App\Services\Soap;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;

/**
 * Único punto de conversión SOAP → REST del sistema.
 *
 * call() arma el envelope de la acción, anexa las credenciales
 * institucionales, envía la petición y devuelve el nodo {Accion}Result
 * como SimpleXMLElement (json_encode lo serializa igual que siempre).
 * Los servicios (URL, versión SOAP, namespace, timeout) se leen de
 * config/soap.php. Cualquier fallo de transporte o de formato se
 * convierte en SoapRequestException: getMessage() es para logs y
 * mensajeCliente() para la respuesta HTTP.
 */
class RnpSoapClient
{
    private const ENVELOPE = [
        '1.1' => 'http://schemas.xmlsoap.org/soap/envelope/',
        '1.2' => 'http://www.w3.org/2003/05/soap-envelope',
    ];

    private const SERVICIO_BASE = [
        'version' => '1.2',
        'namespace' => 'http://servicios.rnp.hn/',
        'credenciales' => true,
    ];

    /** @param array<string, mixed> $config Contenido de config('soap'). */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * Invoca una acción del web service y devuelve su {Accion}Result.
     *
     * @param array<string, scalar|null> $parametros Parámetros propios de la acción, en el orden del WSDL.
     * @param string $servicio Clave de config('soap.servicios').
     *
     * @throws SoapRequestException
     */
    public function call(string $accion, array $parametros = [], string $servicio = 'principal'): SimpleXMLElement
    {
        $cfg = $this->servicio($servicio, $accion);

        if ($cfg['credenciales']) {
            $parametros += (array) ($this->config['credenciales'] ?? []);
        }

        try {
            $peticion = Http::withBody($this->envelope($accion, $parametros, $cfg), 'text/xml; charset=utf-8')
                // Los .asmx aceptan SOAPAction también con envelope 1.2; es lo que usa producción.
                ->withHeaders(['SOAPAction' => '"' . $cfg['namespace'] . $accion . '"'])
                ->timeout((int) $cfg['timeout'])
                ->connectTimeout(10);

            if (empty($this->config['verificar_ssl'])) {
                $peticion = $peticion->withoutVerifying();
            }

            $respuesta = $peticion->post($cfg['url']);
        } catch (ConnectionException $e) {
            throw new SoapRequestException("Sin conexión con '{$servicio}' al invocar {$accion}: {$e->getMessage()}", $accion, $e);
        }

        if ($respuesta->failed()) {
            throw new SoapRequestException(
                "HTTP {$respuesta->status()} de '{$servicio}' al invocar {$accion}: " . $this->resumen($respuesta->body()),
                $accion,
            );
        }

        $result = $this->result($respuesta->body(), $accion, $cfg['namespace']);

        // El .asmx responde HTTP 200 aunque rechace las credenciales institucionales
        // (ErrData con TipoDeError UII). Sin este corte cada pantalla lo mostraba como
        // "no encontrado", cuando es un problema de configuración del servidor.
        if (trim((string) ($result->ErrData->TipoDeError ?? '')) === 'UII') {
            $detalle = mb_substr(trim((string) ($result->ErrData->DescripcionError ?? '')), 0, 160);
            throw new SoapRequestException("Credenciales institucionales rechazadas por '{$servicio}' al invocar {$accion}: {$detalle}", $accion);
        }

        return $result;
    }

    /**
     * @return array{url: string, version: string, namespace: string, credenciales: bool, timeout: int}
     * @throws SoapRequestException
     */
    private function servicio(string $clave, string $accion): array
    {
        $cfg = $this->config['servicios'][$clave] ?? null;

        if (!is_array($cfg) || empty($cfg['url'])) {
            throw new SoapRequestException("Servicio SOAP '{$clave}' sin URL en config/soap.php (acción {$accion})", $accion);
        }

        $cfg += self::SERVICIO_BASE + ['timeout' => $this->config['timeout'] ?? 60];

        if (!isset(self::ENVELOPE[$cfg['version']])) {
            throw new SoapRequestException("Versión SOAP '{$cfg['version']}' no soportada en el servicio '{$clave}'", $accion);
        }

        return $cfg;
    }

    private function envelope(string $accion, array $parametros, array $cfg): string
    {
        $cuerpo = '';
        foreach ($parametros as $etiqueta => $valor) {
            $texto = is_bool($valor) ? ($valor ? 'true' : 'false') : (string) $valor;
            $cuerpo .= "<{$etiqueta}>" . htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</{$etiqueta}>";
        }

        return '<?xml version="1.0" encoding="utf-8"?>'
            . '<soap:Envelope xmlns:soap="' . self::ENVELOPE[$cfg['version']] . '"><soap:Body>'
            . "<{$accion} xmlns=\"{$cfg['namespace']}\">{$cuerpo}</{$accion}>"
            . '</soap:Body></soap:Envelope>';
    }

    /** @throws SoapRequestException */
    private function result(string $xml, string $accion, string $namespace): SimpleXMLElement
    {
        $previo = libxml_use_internal_errors(true);

        try {
            $doc = simplexml_load_string(trim($xml));
            if (!$doc instanceof SimpleXMLElement) {
                throw new SoapRequestException("La respuesta de {$accion} no es XML: " . $this->resumen($xml), $accion);
            }

            $body = null;
            $nsEnvelope = '';
            foreach (self::ENVELOPE as $ns) {
                $candidato = $doc->children($ns)->Body;
                if ($candidato->getName() === 'Body') {
                    [$body, $nsEnvelope] = [$candidato, $ns];
                    break;
                }
            }
            if ($body === null) {
                throw new SoapRequestException("La respuesta de {$accion} no trae Body SOAP", $accion);
            }

            $fault = $body->children($nsEnvelope)->Fault;
            if ($fault->getName() === 'Fault') {
                $detalle = trim((string) $fault->children()->faultstring)
                    ?: trim((string) $fault->children($nsEnvelope)->Reason->Text);
                throw new SoapRequestException("Fault SOAP en {$accion}: {$detalle}", $accion);
            }

            $nsRespuesta = $doc->getNamespaces(true)[''] ?? $namespace;
            $result = $body->children($nsRespuesta)->{$accion . 'Response'}->{$accion . 'Result'};
            if ($result->getName() !== $accion . 'Result') {
                throw new SoapRequestException("La respuesta no contiene {$accion}Result", $accion);
            }

            return $result;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previo);
        }
    }

    /** Primeros caracteres de un cuerpo inesperado, sin etiquetas, para el log. */
    private function resumen(string $cuerpo): string
    {
        $texto = trim((string) preg_replace('/\s+/', ' ', strip_tags($cuerpo)));

        return $texto === '' ? '(vacío)' : mb_substr($texto, 0, 160);
    }
}
