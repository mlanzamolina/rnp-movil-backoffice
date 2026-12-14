<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\RnpSoapClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Verificación biométrica de huellas contra el sistema MBSS (nivel A). */
class HuellaController extends Controller
{
    public function __construct(private readonly RnpSoapClient $soap)
    {
    }

    /** Verifica hasta 10 huellas WSQ (finger_01 … finger_10) contra la identidad indicada. */
    public function validar(Request $request): JsonResponse
    {
        $request->validate(['dni' => 'required']);

        $huella = (array) config('soap.servicios.huella');
        $parametros = [
            'transaction_number' => $huella['transaction_number'] ?? '',
            'transaction_client' => $huella['transaction_client'] ?? '',
            'identity_number' => $request->input('dni'),
        ];
        for ($dedo = 1; $dedo <= 10; $dedo++) {
            $campo = 'finger_' . str_pad((string) $dedo, 2, '0', STR_PAD_LEFT);
            $parametros['wsq_' . $campo] = $request->input($campo, '');
        }

        $resultado = $this->soap->call('mbssVerify_wsq', $parametros, 'huella');
        $validada = (string) $resultado->ResultCode === 'HIT';

        return ApiHelpers::onlysuccess($validada ? 'Huella validada con éxito.' : 'Huella no validada.');
    }
}
