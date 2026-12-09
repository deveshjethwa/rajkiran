<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsAppWebhookController extends Controller
{
    /**
     * Meta webhook verification handshake.
     */
    public function verify(Request $request, WhatsAppService $whatsapp): Response
    {
        $token = $whatsapp->verifyToken();

        if ($token !== '' && $request->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200);
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request, WhatsAppService $whatsapp): JsonResponse
    {
        $secret = $whatsapp->appSecret();

        if ($secret === '') {
            return response()->json(['message' => 'Webhook signature secret is not configured.'], 403);
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $updated = $whatsapp->handleWebhook($request->json()->all());

        return response()->json(['updated' => $updated]);
    }
}
