<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\RnpSoapClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Servicios para los kioskos de autoservicio (nivel A). Van al web service
 * WSkioskos, salvo la lista de kioskos que vive en el servicio principal.
 */
class KioskoController extends Controller
{
    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    public function listaKioskos(): JsonResponse
    {
        return ApiHelpers::exito([$this->soap->call('Lst_Kioscos')], 'Lista Kioscos');
    }

    public function defunciones(string $dni): JsonResponse
    {
        return $this->kiosko('Lst_Defunciones', ['NumeroIdentidad' => $dni], __('Defunciones'));
    }

    public function matrimonios(string $dni): JsonResponse
    {
        return $this->kiosko('Lst_Matrimonios', ['NumeroIdentidad' => $dni], __('Matrimonios'));
    }

    public function arbolGenealogico(string $dni): JsonResponse
    {
        return $this->kiosko('Qry_ArbolGenealogico', ['identidad' => $dni], __('Arbol Genealogico'));
    }

    public function lugaresEntregaDni(string $codigoKiosko): JsonResponse
    {
        return $this->kiosko('Lst_LugaresEntregaDNI', ['CodigoKiosco' => $codigoKiosko], __('Lugares de Entrega DNI'));
    }

    public function ultimoDni(string $dni): JsonResponse
    {
        return $this->kiosko('Qry_RecuperarUltimoDNI', ['identidad' => $dni], __('Ultimo DNI'));
    }

    public function compararFoto(Request $request): JsonResponse
    {
        $request->validate(['NumeroIdentidad' => 'required', 'imgFoto' => 'required']);

        return $this->kiosko('Qry_ComparaFotoInscrito', $request->only(['NumeroIdentidad', 'imgFoto']), __('Compara Foto Inscrito'));
    }

    public function compararHuella(Request $request): JsonResponse
    {
        $request->validate(['NumeroIdentidad' => 'required', 'imgHuella' => 'required']);

        return $this->kiosko('Qry_ComparaHuellaInscrito', [
            'NumeroIdentidad' => $request->input('NumeroIdentidad'),
            'imgHuella' => $request->input('imgHuella'),
            'Digito' => 0,
        ], __('Compara Huella Inscrito'));
    }

    public function certificadoMatrimonio(Request $request): JsonResponse
    {
        return $this->certificado('Qry_CertificadoMatrimonio', $request, __('Certificado Matrimonio'));
    }

    public function certificadoDefuncion(Request $request): JsonResponse
    {
        return $this->certificado('Qry_CertificadoDefuncion', $request, __('Certificado Defuncion'));
    }

    /** Pendiente de habilitar el cobro TGR: responde el marcador acordado con la app. */
    public function crearReciboTgr(): JsonResponse
    {
        return ApiHelpers::exito(['Estado' => 'true'], __('Proximamente'));
    }

    public function recuperarReciboTgr(Request $request): JsonResponse
    {
        $request->validate(['numeroIdentidad' => 'required', 'numeroRecibo' => 'required']);

        return $this->kiosko('Qry_RecuperarReciboTGR1', ['NumeroRecibo' => $request->input('numeroRecibo')], __('Recuperar Recibo TGR'));
    }

    public function validarReciboTgrConOrigen(Request $request): JsonResponse
    {
        $request->validate([
            'numeroRecibo' => 'required',
            'numeroIdentidad' => 'required',
            'tipoCertificacion' => 'required',
            'codigoDepartamentoEmision' => 'required',
            'codigoMunicipioEmision' => 'required',
        ]);

        return $this->kiosko('ValidarReciboTGR1ConOrigen', [
            'NumeroRecibo' => $request->input('numeroRecibo'),
            'NumeroIdentidad' => $request->input('numeroIdentidad'),
            'TipoCertificado' => $request->input('tipoCertificacion'),
            'CodigoDepartamentoEmision' => $request->input('codigoDepartamentoEmision'),
            'CodigoMunicipioEmision' => $request->input('codigoMunicipioEmision'),
        ], __('Validar Recibo TGR con Origen'));
    }

    public function comprobanteReposicionDni(Request $request): JsonResponse
    {
        $campos = ['NumeroIdentidad', 'NumeroSeguimiento', 'NumeroRecibo', 'CodigoUbicacionEntrega', 'NumeroReferencia'];
        $request->validate(array_fill_keys($campos, 'required'));

        return $this->kiosko('Qry_ComprobanteReposicionDNI', $request->only($campos), __('Comprobante Reposicion DNI'));
    }

    public function reimpresionReposicionDni(Request $request): JsonResponse
    {
        $request->validate(['NumeroIdentidad' => 'required', 'CodigoGUID' => 'required']);

        return $this->kiosko('Qry_ReimpresionReposicionDNI', $request->only(['NumeroIdentidad', 'CodigoGUID']), __('Reimpresion Reposicion DNI'));
    }

    private function certificado(string $accion, Request $request, string $titulo): JsonResponse
    {
        $request->validate(['numeroIdentidad' => 'required', 'identidadConsultante' => 'required', 'numeroRecibo' => 'required']);

        return $this->kiosko($accion, [
            'NumeroIdentidad' => $request->input('numeroIdentidad'),
            'IdentidadConsultante' => $request->input('identidadConsultante'),
            'NumeroRecibo' => $request->input('numeroRecibo'),
        ], $titulo);
    }

    private function kiosko(string $accion, array $parametros, string $titulo): JsonResponse
    {
        return ApiHelpers::exito([$this->soap->call($accion, $parametros, 'kiosko')], $titulo);
    }
}
