<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use App\Services\ExpoPushService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PushNotificationController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $request->validate([
            'blog_id' => 'required|integer',
            'title'   => 'required|string',
            'body'    => 'required|string',
        ]);

        $tokens = PushToken::where('disabled', false)
            ->pluck('expo_token');

        if ($tokens->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No hay tokens activos',
            ], 404);
        }

        $messages = $tokens->map(fn ($token) => [
            'to' => $token,
            'title' => $request->title,
            'body' => $request->body,
            'sound' => 'default',
            'priority' => 'high',
            'channelId' => 'default',
            'data' => [
                'blog_id' => $request->blog_id,
                'messageType' => 'noticias',
                'url' => "myapp://noticia/{$request->blog_id}",
            ],
        ])->toArray();

        $response = app(ExpoPushService::class)->send($messages);

        // Deshabilitar tokens inválidos
        if (isset($response['data'])) {
            foreach ($response['data'] as $i => $result) {
                if (($result['status'] ?? null) === 'error') {
                    PushToken::where('expo_token', $messages[$i]['to'])
                        ->update(['disabled' => true]);
                }
            }
        }

        return response()->json([
            'ok' => true,
            'expo_response' => $response,
        ]);
    }
}
