<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Models\Clasificacion;
use App\Models\Depto;
use App\Models\Municipio;
use App\Models\Rcm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Registros Civiles Municipales: mapa, catálogos de ubicación y clasificaciones (nivel C). */
class RcmController extends Controller
{
    /** Lista paginada con filtros y relaciones opcionales (?with=a,b). Envelope propio: { success, data }. */
    public function index(Request $request): JsonResponse
    {
        $query = Rcm::select('id', 'codigo', 'name', 'id_clasificacion', 'idDepto', 'idMunicipio', 'latitud', 'longitud', 'direccion', 'telefono', 'foto')
            ->whereNotNull('latitud');

        foreach (['id' => 'id', 'status' => 'status', 'idDepto' => 'idDepto', 'idMunicipio' => 'idMunicipio', 'idClasificacion' => 'id_clasificacion'] as $parametro => $columna) {
            if ($request->has($parametro)) {
                $query->where($columna, $request->input($parametro));
            }
        }

        if ($request->has('search')) {
            $buscar = $request->input('search');
            $query->where(fn ($q) => $q->where('name', 'LIKE', "%{$buscar}%")->orWhere('codigo', 'LIKE', "%{$buscar}%"));
        }

        if ($request->has('with')) {
            $query->with(explode(',', $request->input('with')));
        }

        $direccion = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $rcms = $query->orderBy($request->get('sort', 'created_at'), $direccion)
            ->paginate((int) $request->get('per_page', 30));

        $rcms->getCollection()->transform(function ($rcm) {
            $rcm->foto = $rcm->foto ? Storage::url($rcm->foto) : null;

            return $rcm;
        });

        return response()->json(['success' => true, 'data' => $rcms]);
    }

    public function departamentos(): JsonResponse
    {
        $deptos = Depto::select('id', 'codigodepto', 'nombredepto')->get();

        return ApiHelpers::exito(['deptos' => $deptos], __('Departamentos'));
    }

    public function municipios(string $codigoDepto): JsonResponse
    {
        $municipios = Municipio::select('id', 'codigodepto', 'codigomunicipio', 'nombremunicipio')
            ->where('codigodepto', $codigoDepto)
            ->get();

        return ApiHelpers::exito(['municipios' => $municipios], __('Municipios'));
    }

    public function clasificaciones(): JsonResponse
    {
        $clasificaciones = Clasificacion::select('id', 'name')->orderBy('id')->get();

        return ApiHelpers::exito(['clasificaciones' => $clasificaciones], __('Clasificaciones'));
    }
}
