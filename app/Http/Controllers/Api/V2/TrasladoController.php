<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Models\Traslados;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Solicitudes de traslado del lugar de entrega del DNI (nivel B crear, A consultar). */
class TrasladoController extends Controller
{
    private const CAMPOS = [
        'dni', 'num_secuencia',
        'codigo_departamento_origen', 'nombre_departamento_origen', 'codigo_municipio_origen', 'nombre_municipio_origen',
        'codigo_centro_entrega_origen', 'nombre_centro_entrega_origen',
        'codigo_departamento_destino', 'nombre_departamento_destino', 'codigo_municipio_destino', 'nombre_municipio_destino',
        'codigo_centro_entrega_destino', 'nombre_centro_entrega_destino',
        'correo', 'telefono', 'fecha_inicio_gestion', 'estatus',
    ];

    public function crear(Request $request): JsonResponse
    {
        $request->validate(['dni' => 'required'], ['dni.required' => 'El campo DNI es obligatorio.']);

        if (Traslados::where('num_secuencia', $request->input('num_secuencia'))->exists()) {
            throw new ApiException('YA_EXISTE', __('Ya existe numero de secuencia para el traslado.'), 409);
        }

        $traslado = Traslados::create(array_merge($request->all(), [
            'fecha_inicio_gestion' => Carbon::now()->toDateTimeString(),
            'estatus' => 0, // pendiente
        ]));

        return ApiHelpers::exito(['Traslado' => ['id' => $traslado->id, 'dni' => $traslado->dni]], __('Registro de Traslado Exitoso'));
    }

    public function ver(string $dni): JsonResponse
    {
        $traslado = Traslados::select(self::CAMPOS)->where('dni', $dni)->first();

        if (!$traslado) {
            throw new ApiException('NO_ENCONTRADO', __('No se encontró traslado con ese DNI.'), 404);
        }

        return ApiHelpers::exito(['Traslado' => $traslado], __('Traslado encontrado correctamente'));
    }
}
