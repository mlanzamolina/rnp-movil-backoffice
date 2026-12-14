<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\RnpSoapClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SimpleXMLElement;

/** Revisión ciudadana del árbol genealógico (consultas nivel A, actualización nivel B). */
class RevisionArbolController extends Controller
{
    /** Datos del otro progenitor y de contacto que no salen al cliente. */
    private const CAMPOS_RESERVADOS = [
        'OPTipoIdentidad', 'OPNumeroIdentidad', 'OPNombres', 'OPPrimerApellido',
        'OMTipoIdentidad', 'OMNumeroIdentidad', 'OMNombres', 'OMPrimerApellido',
        'TelefonoContacto', 'CorreoContacto',
    ];

    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    public function padre(string $dni): JsonResponse
    {
        $xml = $this->soap->call('Lst_RevisionArbolxPadre', ['NumeroIdentidad' => $dni]);

        return ApiHelpers::exito([$this->sinReservados($xml)], 'Revision Arbol por Padre');
    }

    public function inscripcion(string $dni): JsonResponse
    {
        $xml = $this->soap->call('Qry_RevisionArbolxInscripcion', ['NumeroIdentidad' => $dni]);

        return ApiHelpers::exito([$this->sinReservados($xml)], 'Revision Arbol por Inscripcion');
    }

    public function actualizar(Request $request): JsonResponse
    {
        $request->validate(['NumeroIdentidad' => 'required', 'AprobadoXCiudadano' => 'required', 'Comentarios' => 'required']);

        $xml = $this->soap->call('Post_ActualizarRevisionArbolGen', [
            'NumeroIdentidad' => $request->input('NumeroIdentidad'),
            'OrigenRevision' => 'PEI',
            'IdentidadRevisor' => $request->input('IdentidadRevisor'),
            'AprobadoXCiudadano' => $request->input('AprobadoXCiudadano'),
            'Comentarios' => $request->input('Comentarios'),
            'CorreoElectronico' => $request->input('CorreoElectronico'),
            'Telefono' => $request->input('Telefono'),
        ]);

        return ApiHelpers::exito([$xml], 'Actualizar Revision Arbol Genealogico');
    }

    /** Elimina los campos reservados en cualquier nivel del resultado. */
    private function sinReservados(SimpleXMLElement $nodo): SimpleXMLElement
    {
        $quitar = [];
        foreach ($nodo->children() as $hijo) {
            if (in_array($hijo->getName(), self::CAMPOS_RESERVADOS, true)) {
                $quitar[] = $hijo;
            } else {
                $this->sinReservados($hijo);
            }
        }
        foreach ($quitar as $hijo) {
            unset($hijo[0]);
        }

        return $nodo;
    }
}
