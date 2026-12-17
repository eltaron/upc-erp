<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Messaging\NotificationService;
use App\Models\MessageContact;
use App\Models\MessageDelivery;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Sprint 18 — WhatsApp/Telegram staff API. */
class MessagingController extends Controller
{
    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('messaging') && ! $tenant->entitledTo('notifications')) {
            abort(403, tr('المراسلة غير مشمولة في خطة الاشتراك', 'Messaging is not included in your plan'));
        }
    }

    public function status(NotificationService $service): JsonResponse
    {
        $this->guard();

        return response()->json([
            'whatsapp' => ['configured' => $service->adapter('whatsapp')->configured()],
            'telegram' => ['configured' => $service->adapter('telegram')->configured()],
            'templates' => array_keys(NotificationService::TEMPLATES),
            'deliveriesByStatus' => MessageDelivery::query()
                ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function send(Request $request, NotificationService $service): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'channel' => 'required|string|in:whatsapp,telegram',
            'address' => 'required|string|max:60',
            'template' => 'nullable|string|max:60',
            'params' => 'nullable|array',
            'body' => 'nullable|string|max:2000',
            'name' => 'nullable|string|max:120',
        ]);
        $template = $data['template'] ?? 'generic';
        $params = $data['params'] ?? [];
        if ($template === 'generic') {
            $params['body'] = $data['body'] ?? '';
        }
        $delivery = $service->notify($data['channel'], $data['address'], $template, $params,
            ['name' => $data['name'] ?? null]);

        return response()->json($this->deliveryPayload($delivery), 201);
    }

    public function deliveries(Request $request): JsonResponse
    {
        $this->guard();
        $rows = MessageDelivery::query()
            ->when($request->query('channel'), fn ($q, $c) => $q->where('channel', $c))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($d) => $this->deliveryPayload($d))->values()]);
    }

    public function contacts(): JsonResponse
    {
        $this->guard();

        return response()->json(['data' => MessageContact::query()->orderByDesc('id')->limit(200)->get()
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'channel' => $c->channel,
                'address' => $c->address, 'optedIn' => (bool) $c->opted_in])->values()]);
    }

    public function setOptIn(Request $request, int $id): JsonResponse
    {
        $this->guard();
        $data = $request->validate(['optedIn' => 'required|boolean']);
        $contact = MessageContact::query()->findOrFail($id);
        $data['optedIn'] ? $contact->optIn() : $contact->optOut();

        return response()->json(['id' => $contact->id, 'optedIn' => (bool) $contact->fresh()->opted_in]);
    }

    public function installmentReminders(Request $request, NotificationService $service): JsonResponse
    {
        $this->guard();
        $days = max(0, min(30, (int) $request->input('days', 3)));
        $deliveries = $service->installmentReminders($days);

        return response()->json([
            'sent' => $deliveries->where('status', 'sent')->count(),
            'stub' => $deliveries->where('status', 'stub')->count(),
            'skippedOptOut' => $deliveries->where('status', 'skipped_opt_out')->count(),
            'total' => $deliveries->count(),
        ]);
    }

    private function deliveryPayload(MessageDelivery $d): array
    {
        return ['id' => $d->id, 'channel' => $d->channel, 'recipient' => $d->recipient,
            'template' => $d->template, 'body' => $d->body, 'status' => $d->status,
            'providerRef' => $d->provider_ref, 'error' => $d->error,
            'sentAt' => $d->sent_at?->toIso8601String()];
    }
}
