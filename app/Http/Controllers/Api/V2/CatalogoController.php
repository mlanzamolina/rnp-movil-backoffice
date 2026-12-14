<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\RnpSoapClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catálogos geográficos y de referencia del RNP (nivel C).
 *
 * Todos son POST con los mismos campos que v1; un campo ausente viaja
 * vacío al web service, como siempre.
 */
class CatalogoController extends Controller
{
    private const PAGINACION = ['MaxCount', 'SkipCount', 'Sorting'];

    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    public function paises(Request $request): JsonResponse
    {
        return $this->listar('Lst_Obtener_Paises', $request, ['CodigoPais'], 'Paises');
    }

    public function departamentos(Request $request): JsonResponse
    {
        return $this->listar('Lst_Obtener_Departamentos', $request, ['CodigoDepartamento'], 'Departamento');
    }

    public function municipios(Request $request): JsonResponse
    {
        return $this->listar('Lst_Obtener_Municipios', $request, ['CodigoDepartamento', 'CodigoMunicipio'], 'Municipios');
    }

    public function barrios(Request $request): JsonResponse
    {
        return $this->listar(
            'Lst_Obtener_Barrios',
            $request,
            ['CodigoDepartamento', 'CodigoMunicipio', 'CodigoCiudad', 'CodigoBarrio', 'Buscar'],
            'Barrios',
            'barrios',
        );
    }

    public function gruposEtnicos(Request $request): JsonResponse
    {
        return $this->listar('Lst_Obtener_GrupoEtnico', $request, ['CodigoGrupoEtnico'], 'Grupo Etnicos');
    }

    public function parentescos(Request $request): JsonResponse
    {
        return $this->listar('Lst_Obtener_Parentesco', $request, ['CodigoParentesco'], 'Parentesco');
    }

    public function centrosEntrega(Request $request): JsonResponse
    {
        return $this->listar('Lst_Obtener_CentrosDeEntrega', $request, ['CodigoDepartamento', 'CodigoMunicipio'], 'Centros De Entrega');
    }

    private function listar(string $accion, Request $request, array $filtros, string $titulo, string $servicio = 'principal'): JsonResponse
    {
        $parametros = [];
        foreach ([...$filtros, ...self::PAGINACION] as $campo) {
            $parametros[$campo] = $request->input($campo);
        }

        return ApiHelpers::exito([$this->soap->call($accion, $parametros, $servicio)], $titulo);
    }
}
