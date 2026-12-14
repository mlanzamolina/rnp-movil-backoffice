<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\RnpSoapClient;
use App\Services\Soap\SoapRequestException;
use Barryvdh\Snappy\Facades\SnappyPdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Consultas de inscripción por número de identidad (nivel A).
 *
 * Cada método es: parámetros → RnpSoapClient::call → envelope de éxito.
 * Los errores del web service los convierte bootstrap/app.php.
 */
class InscripcionController extends Controller
{
    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    /** Inscripción de nacimiento con la edad calculada en el servidor. */
    public function nacimiento(string $dni): JsonResponse
    {
        $xml = $this->soap->call('Qry_InscripcionNacimiento', ['NumeroIdentidad' => $dni]);

        $nacimiento = trim((string) $xml->FechaDeNacimiento);
        $fecha = $nacimiento !== '' ? Carbon::parse($nacimiento) : null;

        return ApiHelpers::exito([
            'InscripcionNacimiento' => $xml,
            'Edad' => $fecha?->age,
            'EdadMeses' => $fecha ? (int) $fecha->diffInMonths(Carbon::now()) : null,
            'FechaServidor' => Carbon::now()->format('d-m-Y'),
        ], 'Inscripción de Nacimiento');
    }

    public function certificadoNacimiento(string $dni): JsonResponse
    {
        return ApiHelpers::exito([$this->soap->call('Qry_CertificadoNacimiento', ['NumeroIdentidad' => $dni])], 'Certificado Nacimiento');
    }

    public function completa(string $dni): JsonResponse
    {
        return ApiHelpers::exito([
            'InfoCompletaInscripcion' => $this->soap->call('Qry_InfCompletaInscripcion', ['NumeroIdentidad' => $dni]),
            'FechaServidor' => Carbon::now()->format('d-m-Y'),
        ], 'Información Completa de Inscripción');
    }

    public function arbolGenealogico(string $dni): JsonResponse
    {
        return ApiHelpers::exito([$this->soap->call('Qry_ArbolGenealogico', ['identidad' => $dni])], 'Arbol Genealogico');
    }

    public function arbolGenNuclear(string $dni): JsonResponse
    {
        return ApiHelpers::exito([$this->soap->call('Qry_ArbolGenNuclear', ['identidad' => $dni])], 'Arbol Genealogico');
    }

    public function dniParaTraslado(string $dni): JsonResponse
    {
        return ApiHelpers::exito([$this->soap->call('Lst_Obtener_DNIParaTraslado', ['NumeroIdentidad' => $dni])], 'DNI Para Traslado');
    }

    /** Resuelve la identidad a partir del enlace del código de barras o QR del DNI. */
    public function codigoBarras(Request $request): JsonResponse
    {
        $request->validate(['LinkCB' => 'required']);

        return ApiHelpers::exito([
            'IdentidadxCodigoBarras' => $this->soap->call('qry_RecuperaDNIxQR', ['CodigoQR' => $request->input('LinkCB')]),
            'FechaServidor' => Carbon::now()->format('d-m-Y'),
        ], 'Identidad por Código de Barras');
    }

    /** Compara una foto (Base64) contra la del inscrito. */
    public function compararFoto(Request $request): JsonResponse
    {
        $request->validate(['NumeroIdentidad' => 'required', 'imgFoto' => 'required']);

        return ApiHelpers::exito([
            'ComparaFotoInscrito' => $this->soap->call('Qry_ComparaFotoInscrito', $request->only(['NumeroIdentidad', 'imgFoto'])),
            'FechaServidor' => Carbon::now()->format('d-m-Y'),
        ], 'Comparación de Foto de Inscrito');
    }

    /** Datos del ciudadano y, opcionalmente, de su padre y madre. */
    public function ciudadano(Request $request): JsonResponse
    {
        $xml = $this->soap->call('Lst_Obtener_Ciudadano', [
            'DNICiudadano' => $request->input('DNICiudadano'),
            'DNIPadre' => $request->input('DNIPadre'),
            'DNIMadre' => $request->input('DNIMadre'),
        ]);

        return ApiHelpers::exito([$xml], 'Ciudadano');
    }

    /** Carnet PDF (Base64) a partir del código del QR de validación del DNI. */
    public function carnet(string $codigo): JsonResponse
    {
        $datadirec = $this->soap->call('qry_RecuperaDNIxQR', ['CodigoQR' => 'http://www.rnp.hn/valida/' . $codigo]);

        $dni = trim((string) $datadirec->DNI);
        if ($dni === '') {
            // El WS de fotos responde HTTP 500 si la identidad va vacía: se corta aquí con el motivo real.
            $motivo = trim((string) $datadirec->ErrData) ?: 'No se encontró el DNI para el código consultado.';
            Log::warning('carnet: qry_RecuperaDNIxQR sin DNI', ['motivo' => $motivo]);

            throw new ApiException('IDENTIDAD_NO_ENCONTRADA', $motivo, 404);
        }

        try {
            $foto = (string) $this->soap->call('Qry_FotoInscrito', ['NumeroIdentidad' => $dni])->Foto;
        } catch (SoapRequestException $e) {
            report($e);
            $foto = null; // el carnet sale sin foto, como siempre
        }

        $html = view('carnet', compact('datadirec', 'foto'))->render();

        return ApiHelpers::exito([base64_encode(SnappyPdf::loadHTML($html)->output())], __('Validacion DNI'));
    }
}
