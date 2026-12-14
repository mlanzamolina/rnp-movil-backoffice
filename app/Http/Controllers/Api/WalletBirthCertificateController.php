<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\WalletPassException;
use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletPassService;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * Endpoint de pases Wallet para la Certificación de Nacimiento
 * (RNP Móvil).
 *
 * Contrato (PDF §1-§3): GET /api/obtenerPaseWalletNacimiento/{dni}
 * protegido por X-API-KEY. Responde siempre el envelope
 * { "data": [ { "PaseApple": ..., "PaseGoogle": ... } ] } y nunca
 * expone detalle técnico al cliente; la trazabilidad queda en logs.
 */
class WalletBirthCertificateController extends Controller
{
    public function show(string $dni, WalletPassService $walletPassService): JsonResponse
    {
        $dni = trim($dni);

        if (!preg_match('/^[0-9]{13}$/', $dni)) {
            return $this->respond(['data' => [], 'message' => 'DNI mal formado'], 400);
        }

        try {
            $result = $walletPassService->birthCertificatePass($dni);
        } catch (WalletPassException $e) {
            report($e);

            return $this->respond(
                ['data' => [], 'message' => 'No se pudo generar el pase'],
                $e->httpStatus(),
            );
        } catch (Throwable $e) {
            report($e);

            return $this->respond(['data' => [], 'message' => 'No se pudo generar el pase'], 500);
        }

        if ($result === null) {
            return $this->respond(['data' => []], 404);
        }

        return $this->respond([
            'data' => [[
                'PaseApple' => $result['apple'] ?? '',
                'PaseGoogle' => $result['google'] ?? '',
            ]],
        ], 200);
    }

    /**
     * Sirve un .pkpass generado en modo return_mode=url
     * (Content-Type application/vnd.apple.pkpass, PDF §13).
     */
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

    /**
     * Respuesta JSON del endpoint. Cache-Control: no-store porque el
     * cuerpo puede contener un .pkpass en Base64 y datos personales.
     */
    private function respond(array $payload, int $status): JsonResponse
    {
        return response()
            ->json($payload, $status, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'no-store');
    }
}
