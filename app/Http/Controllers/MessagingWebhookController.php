<?php

namespace App\Http\Controllers;

use App\Models\MessageContact;
use App\Models\MessageDelivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Sprint 18 — inbound webhooks.
 * WhatsApp: GET verification handshake + delivery status updates.
 * Telegram: /start opts in, /stop opts out (chat id = address).
 */
class MessagingWebhookController extends Controller
{
    public function whatsappVerify(Request $request): Response
    {
        $expected = (string) config('saas.messaging.whatsapp.webhook_verify_token', '');
        if ($expected !== '' && hash_equals($expected, (string) $request->query('hub_verify_token', ''))
            && $request->query('hub_mode') === 'subscribe') {
            return response((string) $request->query('hub_challenge', ''), 200);
        }

        return response('Forbidden', 403);
    }

    public function whatsapp(Request $request): JsonResponse
    {
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $status) {
                    MessageDelivery::withoutTenantScope()
                        ->where('provider_ref', $status['id'] ?? '')
                        ->update(['status' => match ($status['status'] ?? '') {
                            'delivered' => 'delivered', 'read' => 'read',
                            'failed' => 'failed', default => 'sent',
                        }]);
                }
                // Inbound "STOP" (Arabic/English) opts the sender out.
                foreach ((array) ($change['value']['messages'] ?? []) as $message) {
                    $text = mb_strtolower(trim((string) ($message['text']['body'] ?? '')));
                    if (in_array($text, ['stop', 'إيقاف', 'ايقاف', 'الغاء', 'إلغاء'], true)) {
                        MessageContact::withoutTenantScope()
                            ->where('channel', 'whatsapp')
                            ->where('address', 'like', '%'.($message['from'] ?? ''))
                            ->get()->each->optOut();
                    }
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    public function telegram(Request $request): JsonResponse
    {
        $secret = (string) config('saas.messaging.telegram.webhook_secret', '');
        if ($secret !== '' && ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token', ''))) {
            return response()->json(['ok' => false], 401);
        }
        $message = (array) $request->input('message', []);
        $chatId = (string) ($message['chat']['id'] ?? '');
        $text = trim((string) ($message['text'] ?? ''));
        if ($chatId !== '' && str_starts_with($text, '/start')) {
            MessageContact::withoutTenantScope()->updateOrCreate(
                ['channel' => 'telegram', 'address' => $chatId],
                ['name' => trim(($message['chat']['first_name'] ?? '').' '.($message['chat']['last_name'] ?? '')) ?: null,
                    'opted_in' => true, 'opted_in_at' => now(), 'opted_out_at' => null]
            );
        } elseif ($chatId !== '' && str_starts_with($text, '/stop')) {
            MessageContact::withoutTenantScope()
                ->where('channel', 'telegram')->where('address', $chatId)
                ->get()->each->optOut();
        }

        return response()->json(['ok' => true]);
    }
}
