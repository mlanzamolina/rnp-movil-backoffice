<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\RnpSoapClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Estado de expedientes CODEX (nivel A). */
class ExpedienteController extends Controller
{
    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    /** Consulta por idExpediente. El estado técnico queda en EstadoOld y su traducción en Estado. */
    public function consultar(Request $request): JsonResponse
    {
        $request->validate(['idExpediente' => 'required|string']);

        $xml = $this->soap->call('Lst_ExpedienteCODEX', ['IdExpediente' => $request->input('idExpediente')]);
        $expediente = json_decode(json_encode($xml), true);

        if (isset($expediente['ExpedienteEstado']) && is_array($expediente['ExpedienteEstado'])) {
            $estado = $expediente['ExpedienteEstado'];
            $tecnico = $estado['Estado'] ?? null;
            $traduccion = $estado['Traduccion'] ?? null;
            unset($estado['Estado'], $estado['Traduccion']);
            $estado['EstadoOld'] = $tecnico;
            $estado['Estado'] = $traduccion;
            $expediente['ExpedienteEstado'] = $estado;
        }

        return ApiHelpers::exito([$expediente], 'Lst_ExpedienteCODEX');
    }
}
