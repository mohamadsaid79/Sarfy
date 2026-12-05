<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessTelegramUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.telegram.webhook_secret');
        if (!empty($secret)) {
            $headerSecret = $request->header('X-Telegram-Bot-Api-Secret-Token');
            if (!hash_equals($secret, (string) $headerSecret)) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
        }

        ProcessTelegramUpdate::dispatch($request->all());

        return response()->json(['ok' => true]);
    }
}
