<?php

namespace App\Messaging;

use App\Models\InstallmentSchedule;
use App\Models\MessageContact;
use App\Models\MessageDelivery;
use Illuminate\Support\Collection;

/**
 * Sprint 18 — template notifications over WhatsApp/Telegram with opt-in
 * enforcement and a full delivery log. Unconfigured channels degrade to
 * logged stubs instead of failing silently or pretending to send.
 */
class NotificationService
{
    /** Message templates with {placeholder} substitution (Arabic first). */
    public const TEMPLATES = [
        'installment_reminder' => 'تذكير: قسط وحدة {unit} بمبلغ {amount} يستحق بتاريخ {due_date}. شكرًا لتعاملكم معنا.',
        'installment_overdue' => 'تنبيه: قسط وحدة {unit} بمبلغ {amount} متأخر منذ {due_date}. يرجى السداد أو التواصل معنا.',
        'approval_request' => 'طلب اعتماد: {title}. يرجى المراجعة في النظام.',
        'maintenance_update' => 'تحديث طلب الصيانة #{id}: الحالة الآن {status}. {note}',
        'booking_confirmed' => 'تم تأكيد حجز وحدة {unit}. مقدم الحجز {amount}. مرجع الدفع {reference}.',
        'generic' => '{body}',
    ];

    public function adapter(string $channel): ChannelAdapter
    {
        return match ($channel) {
            'whatsapp' => new WhatsAppAdapter,
            'telegram' => new TelegramAdapter,
            default => new StubAdapter($channel),
        };
    }

    public function render(string $template, array $params): string
    {
        $body = self::TEMPLATES[$template] ?? self::TEMPLATES['generic'];
        foreach ($params as $key => $value) {
            $body = str_replace('{'.$key.'}', (string) $value, $body);
        }

        return preg_replace('/\{[a-z_]+\}/', '', $body);
    }

    public function sendToContact(MessageContact $contact, string $template, array $params = [], array $related = []): MessageDelivery
    {
        $body = $this->render($template, $params);
        if (! $contact->opted_in) {
            return MessageDelivery::create([
                'tenant_id' => $contact->tenant_id, 'contact_id' => $contact->id,
                'channel' => $contact->channel, 'recipient' => $contact->address,
                'template' => $template, 'body' => $body, 'status' => 'skipped_opt_out',
                'related_type' => $related['type'] ?? null, 'related_id' => $related['id'] ?? null,
            ]);
        }
        // WhatsApp template messages use the approved template name when
        // configured; free-form text otherwise (24h window).
        $whatsappTemplate = $contact->channel === 'whatsapp'
            ? config("saas.messaging.whatsapp.templates.$template") : null;
        $result = $this->adapter($contact->channel)
            ->send($contact->address, $body, $whatsappTemplate, array_values($params));

        return MessageDelivery::create([
            'tenant_id' => $contact->tenant_id, 'contact_id' => $contact->id,
            'channel' => $contact->channel, 'recipient' => $contact->address,
            'template' => $template, 'body' => $body, 'status' => $result['status'],
            'provider_ref' => $result['provider_ref'], 'error' => $result['error'],
            'related_type' => $related['type'] ?? null, 'related_id' => $related['id'] ?? null,
            'sent_at' => $result['ok'] ? now() : null,
        ]);
    }

    /** Find-or-create a contact then send. */
    public function notify(string $channel, string $address, string $template, array $params = [], array $owner = []): MessageDelivery
    {
        $contact = MessageContact::firstOrCreate(
            ['channel' => $channel, 'address' => $address],
            ['name' => $owner['name'] ?? null, 'owner_type' => $owner['type'] ?? null,
                'owner_id' => $owner['id'] ?? null, 'opted_in' => true, 'opted_in_at' => now()]
        );

        return $this->sendToContact($contact, $template, $params);
    }

    /**
     * Send installment reminders for schedules due within $days (or already
     * overdue) to buyers with a phone on file, on both channels they have.
     * Returns the deliveries created.
     */
    public function installmentReminders(int $days = 3): Collection
    {
        $schedules = InstallmentSchedule::query()
            ->whereDate('due_date', '<=', now()->addDays($days)->toDateString())
            ->whereColumn('paid_amount', '<', 'amount')
            ->with('saleContract.client', 'saleContract.unit:id,code')
            ->orderBy('due_date')->limit(200)->get();
        $deliveries = collect();
        foreach ($schedules as $schedule) {
            $client = $schedule->saleContract?->client;
            if (! $client?->phone) {
                continue;
            }
            $overdue = $schedule->due_date->isPast();
            $deliveries->push($this->notify('whatsapp', $client->phone,
                $overdue ? 'installment_overdue' : 'installment_reminder', [
                    'unit' => $schedule->saleContract?->unit?->code ?? '',
                    'amount' => number_format((float) $schedule->amount - (float) $schedule->paid_amount),
                    'due_date' => $schedule->due_date->toDateString(),
                ], ['type' => 'client', 'id' => $client->id, 'name' => $client->name]));
        }

        return $deliveries;
    }
}
