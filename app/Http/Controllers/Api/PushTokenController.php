<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PushTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'expoToken' => 'required|string',
        ]);

        $token = $request->input('expoToken');

        $record = PushToken::where('expo_token', $token)->first();

        if ($record) {
            $record->update([
                'disabled' => false,
            ]);

            return response()->json([
                'ok' => true,
                'action' => 'updated',
                'id' => $record->id,
            ]);
        }

        $new = PushToken::create([
            'expo_token' => $token,
            'disabled' => false,
        ]);

        return response()->json([
            'ok' => true,
            'action' => 'inserted',
            'id' => $new->id,
        ]);
    }
}
