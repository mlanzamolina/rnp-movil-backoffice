<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use App\Services\ExpoPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Notificaciones push (Expo). Envelope propio del módulo: { ok, ... }. */
class PushController extends Controller
{
    /** Registra o reactiva el token Expo de una instalación (nivel B). */
    public function token(Request $request): JsonResponse
    {
        $request->validate(['expoToken' => 'required|string']);

        $token = PushToken::firstOrNew(['expo_token' => $request->input('expoToken')]);
        $accion = $token->exists ? 'updated' : 'inserted';
        $token->disabled = false;
        $token->save();

        return response()->json(['ok' => true, 'action' => $accion, 'id' => $token->id]);
    }

    /** Envía una noticia a todos los tokens activos y desactiva los que Expo rechace (nivel A). */
    public function notificaciones(Request $request, ExpoPushService $expo): JsonResponse
    {
        $request->validate([
            'blog_id' => 'required|integer',
            'title' => 'required|string',
            'body' => 'required|string',
        ]);

        $tokens = PushToken::where('disabled', false)->pluck('expo_token');
        if ($tokens->isEmpty()) {
            return response()->json(['ok' => false, 'message' => 'No hay tokens activos'], 404);
        }

        $mensajes = $tokens->map(fn ($token) => [
            'to' => $token,
            'title' => $request->input('title'),
            'body' => $request->input('body'),
            'sound' => 'default',
            'priority' => 'high',
            'channelId' => 'default',
            'data' => [
                'blog_id' => $request->input('blog_id'),
                'messageType' => 'noticias',
                'url' => 'myapp://noticia/' . $request->input('blog_id'),
            ],
        ])->values()->all();

        $respuesta = $expo->send($mensajes);

        foreach ($respuesta['data'] ?? [] as $i => $resultado) {
            if (($resultado['status'] ?? null) === 'error') {
                PushToken::where('expo_token', $mensajes[$i]['to'])->update(['disabled' => true]);
            }
        }

        return response()->json(['ok' => true, 'expo_response' => $respuesta]);
    }
}
