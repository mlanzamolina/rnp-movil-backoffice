<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Models\Nnapren;
use App\Models\TerceroAsignado;
use App\Models\TerceroVive;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pre-registro de niñas, niños y adolescentes para enrolamiento (nivel B crear, A consultar). */
class PreRegistroNnaController extends Controller
{
    private const CAMPOS_TERCERO = [
        'dni', 'nombre', 'correo', 'telefono', 'domicilio_completo',
        'departamento_code', 'departamento_label', 'municipio_code', 'municipio_label',
        'city_code', 'city_label', 'barrio_code', 'barrio_label', 'direccion_exacta',
    ];

    public function crear(Request $request): JsonResponse
    {
        $request->validate(['DNI_NNA' => 'required'], ['DNI_NNA.required' => 'El campo DNI es obligatorio.']);

        if (Nnapren::where('DNI_NNA', $request->input('DNI_NNA'))->exists()) {
            throw new ApiException('YA_EXISTE', __('Ya existe una solicitud de pre-enrolamiento pendiente para este DNI.'), 409);
        }

        $ahora = Carbon::now()->toDateTimeString();
        $registro = Nnapren::create(array_merge($request->all(), [
            'FchDeclaPreRegistroNNA' => $ahora,
            'EstadoDeclaPreRegistroNNA' => 'P',
            'FechaProcesaDeclaPreRegistroNNA' => $ahora,
        ]));

        $this->crearTercero(TerceroAsignado::class, 'tercero_a_', $request, $registro->id);
        $this->crearTercero(TerceroVive::class, 'tercero_v_', $request, $registro->id);

        return ApiHelpers::exito([
            'PreRegistroNNA' => ['id' => $registro->id, 'dni_nna' => $registro->DNI_NNA],
        ], __('Registro Exitoso'));
    }

    public function ver(string $dni): JsonResponse
    {
        $registro = Nnapren::with(['terceroAsignado', 'terceroVive'])->where('DNI_NNA', $dni)->first();

        return ApiHelpers::exito(['PreRegistroNNA' => $registro], __('PreRegistroNNA'));
    }

    /** Tercero asignado (tercero_a_*) o con quien vive (tercero_v_*); solo si viene su DNI. */
    private function crearTercero(string $modelo, string $prefijo, Request $request, int $idPrenna): void
    {
        if (!$request->filled($prefijo . 'dni')) {
            return;
        }

        $datos = ['id_prenna' => $idPrenna];
        foreach (self::CAMPOS_TERCERO as $campo) {
            $datos[$campo] = $request->input($prefijo . $campo);
        }

        $modelo::create($datos);
    }
}
