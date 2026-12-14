<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Models\Parametros;
use Illuminate\Http\JsonResponse;

/** Parámetros de configuración publicados a la app (nivel C). */
class ParametroController extends Controller
{
    public function index(): JsonResponse
    {
        $parametros = Parametros::select('id', 'nombre', 'valor')->orderBy('id')->get();

        return ApiHelpers::exito(['parametros' => $parametros], __('Parámetros'));
    }

    public function show(string $nombre): JsonResponse
    {
        $parametro = Parametros::select('id', 'nombre', 'valor')->where('nombre', $nombre)->first();

        if (!$parametro) {
            throw new ApiException('NO_ENCONTRADO', __('El parámetro no existe'), 404);
        }

        return ApiHelpers::exito(['parametro' => $parametro], __('Parametro encontrado'));
    }
}
