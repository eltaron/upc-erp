<?php

namespace Tests\Feature;

use App\Models\MessageContact;
use App\Models\MessageDelivery;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Sprint 18: WhatsApp + Telegram messaging. */
class MessagingTest extends TestCase
{
    public function test_unconfigured_channel_logs_stub_not_fake_sent(): void
    {
        $this->actingAs($this->staff('admin'));
        $status = $this->api('GET', '/erp/api/messaging/status')->assertOk();
        $this->assertFalse($status->json('whatsapp.configured'));

        $res = $this->api('POST', '/erp/api/messaging/send', [
            'channel' => 'whatsapp', 'address' => '+966500000001',
            'template' => 'installment_reminder',
            'params' => ['unit' => 'A-101', 'amount' => '5,000', 'due_date' => '2026-12-20'],
        ])->assertCreated()->assertJsonPath('status', 'stub');
        $this->assertStringContainsString('A-101', $res->json('body'));
        $this->assertDatabaseHas('message_deliveries', ['id' => $res->json('id'), 'status' => 'stub']);
    }

    public function test_whatsapp_cloud_api_send_with_faked_http(): void
    {
        config(['saas.messaging.whatsapp.token' => 'wa-token',
            'saas.messaging.whatsapp.phone_number_id' => '123456']);
        Http::fake(['graph.facebook.com/*' => Http::response([
            'messages' => [['id' => 'wamid.123']],
        ], 200)]);
        $this->actingAs($this->staff('admin'));
        $this->api('POST', '/erp/api/messaging/send', [
            'channel' => 'whatsapp', 'address' => '+966500000002', 'body' => 'مرحبًا',
        ])->assertCreated()->assertJsonPath('status', 'sent')
            ->assertJsonPath('providerRef', 'wamid.123');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'graph.facebook.com/v21.0/123456/messages'));
    }

    public function test_telegram_send_and_opt_out_enforcement(): void
    {
        config(['saas.messaging.telegram.bot_token' => 'bot-token']);
        Http::fake(['api.telegram.org/*' => Http::response([
            'ok' => true, 'result' => ['message_id' => 42],
        ], 200)]);
        $this->actingAs($this->staff('admin'));
        $this->api('POST', '/erp/api/messaging/send', [
            'channel' => 'telegram', 'address' => '999', 'body' => 'تنبيه',
        ])->assertCreated()->assertJsonPath('status', 'sent')
            ->assertJsonPath('providerRef', '42');

        $contact = MessageContact::where('channel', 'telegram')->where('address', '999')->firstOrFail();
        $this->api('POST', "/erp/api/messaging/contacts/{$contact->id}/opt-in", ['optedIn' => false])
            ->assertOk()->assertJsonPath('optedIn', false);
        $this->api('POST', '/erp/api/messaging/send', [
            'channel' => 'telegram', 'address' => '999', 'body' => 'لن يصل',
        ])->assertCreated()->assertJsonPath('status', 'skipped_opt_out');
    }

    public function test_webhooks_whatsapp_status_and_telegram_start_stop(): void
    {
        config(['saas.messaging.whatsapp.webhook_verify_token' => 'verify-me']);
        $this->get('/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=verify-me&hub_challenge=abc123')
            ->assertOk()->assertSee('abc123', false);
        $this->get('/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=abc123')
            ->assertForbidden();

        $delivery = MessageDelivery::create(['channel' => 'whatsapp', 'recipient' => '9665',
            'body' => 'x', 'status' => 'sent', 'provider_ref' => 'wamid.999']);
        $this->postJson('/webhooks/whatsapp', ['entry' => [['changes' => [['value' => [
            'statuses' => [['id' => 'wamid.999', 'status' => 'delivered']],
        ]]]]]])->assertOk();
        $this->assertSame('delivered', $delivery->fresh()->status);

        $this->postJson('/webhooks/telegram', ['message' => [
            'chat' => ['id' => 777, 'first_name' => 'Ahmed'], 'text' => '/start',
        ]])->assertOk();
        $contact = MessageContact::where('channel', 'telegram')->where('address', '777')->firstOrFail();
        $this->assertTrue((bool) $contact->opted_in);
        $this->postJson('/webhooks/telegram', ['message' => [
            'chat' => ['id' => 777], 'text' => '/stop',
        ]])->assertOk();
        $this->assertFalse((bool) $contact->fresh()->opted_in);
    }

    public function test_installment_reminders_run(): void
    {
        $this->actingAs($this->staff('admin'));
        $res = $this->api('POST', '/erp/api/messaging/installment-reminders', ['days' => 365])
            ->assertOk();
        $this->assertSame($res->json('total'),
            $res->json('sent') + $res->json('stub') + $res->json('skippedOptOut'));
    }
}
