<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\SendcloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SendcloudWebhookController extends Controller
{
    public function handle(Request $request, SendcloudService $sendcloudService): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signature = (string) $request->header('Sendcloud-Signature', '');

        if ($signature === '') {
            return response()->json(['error' => 'Missing Sendcloud-Signature header'], 401);
        }

        if (! $sendcloudService->hasWebhookSecret()) {
            return response()->json(['error' => 'Sendcloud secret key is not configured'], 401);
        }

        if (! $sendcloudService->verifyWebhookSignature($rawPayload, $signature)) {
            Log::warning('Sendcloud webhook signature mismatch');
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawPayload, true);
        if (! is_array($payload)) {
            return response()->json(['error' => 'Invalid JSON payload'], 400);
        }

        $action = (string) ($payload['action'] ?? '');
        $parcel = $payload['parcel'] ?? null;

        if (is_array($parcel)) {
            $sendcloudService->syncOrderFromWebhookParcel($parcel, $action);
        }

        return response()->json(['received' => true]);
    }
}
