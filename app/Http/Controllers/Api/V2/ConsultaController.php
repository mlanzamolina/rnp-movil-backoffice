<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Medida 2B: endpoints de datos sin DNI en la URL. El middleware token.consulta
 * deja el DNI en $request->attributes['dni']; aquí se delega a los controladores
 * de inscripciones y wallet. Medida 4: minimización según config('movil.campos_v2').
 */
class ConsultaController extends Controller
{
    public function certificadoNacimiento(Request $request, InscripcionController $inscripciones): JsonResponse
    {
        return $this->minimizar($inscripciones->certificadoNacimiento($request->attributes->get('dni')), 'certificado');
    }

    public function arbolGenNuclear(Request $request, InscripcionController $inscripciones): JsonResponse
    {
        return $this->minimizar($inscripciones->arbolGenNuclear($request->attributes->get('dni')), 'arbol');
    }

    public function paseWallet(Request $request, WalletController $wallet): JsonResponse
    {
        return app()->call([$wallet, 'nacimiento'], ['dni' => $request->attributes->get('dni')]);
    }

    private function minimizar(JsonResponse $respuesta, string $tipo): JsonResponse
    {
        ['conservar' => $conservar, 'quitar' => $quitar] = config("movil.campos_v2.$tipo");
        if ($respuesta->getStatusCode() !== 200 || (!$conservar && !$quitar)) {
            return $respuesta;
        }

        $cuerpo = $respuesta->getData(true);
        foreach ($cuerpo['data'] ?? [] as $i => $item) {
            if (!is_array($item)) {
                continue;
            }
            if ($conservar) {
                $item = array_intersect_key($item, array_flip($conservar));
            }
            foreach ($item as $clave => $valor) {
                if (is_array($valor)) {
                    $item[$clave] = $this->quitar($valor, $quitar); // el titular (primer nivel) conserva su DNI
                }
            }
            $cuerpo['data'][$i] = $item;
        }

        return $respuesta->setData($cuerpo);
    }

    private function quitar(array $datos, array $claves): array
    {
        foreach ($datos as $clave => $valor) {
            if (in_array($clave, $claves, true)) {
                unset($datos[$clave]);
            } elseif (is_array($valor)) {
                $datos[$clave] = $this->quitar($valor, $claves);
            }
        }

        return $datos;
    }
}
