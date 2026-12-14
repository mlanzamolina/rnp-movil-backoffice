<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\WalletPassException;
use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletPassService;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * Pases Wallet (Apple y Google) de la Certificación de Nacimiento (nivel A).
 *
 * Responde siempre el envelope { "data": [ { "PaseApple", "PaseGoogle" } ] }
 * y nunca expone detalle técnico; la trazabilidad queda en logs.
 */
class WalletController extends Controller
{
    public function nacimiento(string $dni, WalletPassService $pases): JsonResponse
    {
        $dni = trim($dni);

        if (!preg_match('/^[0-9]{13}$/', $dni)) {
            return $this->respond(['data' => [], 'message' => 'DNI mal formado'], 400);
        }

        try {
            $resultado = $pases->birthCertificatePass($dni);
        } catch (WalletPassException $e) {
            report($e);

            return $this->respond(['data' => [], 'message' => 'No se pudo generar el pase'], $e->httpStatus());
        } catch (Throwable $e) {
            report($e);

            return $this->respond(['data' => [], 'message' => 'No se pudo generar el pase'], 500);
        }

        if ($resultado === null) {
            return $this->respond(['data' => []], 404);
        }

        return $this->respond([
            'data' => [[
                'PaseApple' => $resultado['apple'] ?? '',
                'PaseGoogle' => $resultado['google'] ?? '',
            ]],
        ], 200);
    }

    /** Sirve un .pkpass generado en modo return_mode=url (Content-Type application/vnd.apple.pkpass). */
    public function pkpass(string $file)
    {
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,150}\.pkpass$/', $file)) {
            return $this->respond(['data' => []], 404);
        }

        $path = rtrim((string) config('wallet.apple.passes_path'), '/\\') . DIRECTORY_SEPARATOR . $file;

        if (!is_file($path)) {
            return $this->respond(['data' => []], 404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/vnd.apple.pkpass',
            'Content-Disposition' => 'attachment; filename="certificado.pkpass"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Cache-Control: no-store porque el cuerpo puede llevar un .pkpass en Base64 y datos personales. */
    private function respond(array $payload, int $status): JsonResponse
    {
        return response()
            ->json($payload, $status, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'no-store');
    }
}
