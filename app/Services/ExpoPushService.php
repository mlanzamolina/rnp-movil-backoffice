<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpoPushService
{
    private string $endpoint = 'https://exp.host/--/api/v2/push/send';

    public function send(array $messages): array
    {
        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->timeout(15) // ⏱️ timeout explícito (segundos)
            ->post($this->endpoint, $messages);

            if ($response->failed()) {
                Log::warning('Expo push respondió con error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'messages_count' => count($messages),
                ]);
            }

            return $response->json();

        } catch (Throwable $e) {

            Log::error('Timeout o error HTTP al enviar push a Expo', [
                'messages_count' => count($messages),
                'exception' => $e->getMessage(),
            ]);

            throw $e; // importante para que el método superior sepa hasta dónde llegó
        }
    }
}
