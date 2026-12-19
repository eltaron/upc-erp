<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Unit;
use Tests\TestCase;

/** Sprint 11: online unit booking with deposit + hold. */
class OnlineBookingTest extends TestCase
{
    private function availableUnit(): Unit
    {
        return Unit::where('status', 'available')->firstOrFail();
    }

    public function test_public_listing_and_plan_data(): void
    {
        $this->get('/units')->assertOk()->assertSee('المخطط التفاعلي', false);
        $plan = $this->getJson('/units/plan-data')->assertOk()->json('floors');
        $this->assertNotEmpty($plan);
        $codes = collect($plan)->flatMap(fn ($f) => collect($f['units'])->pluck('code'));
        $this->assertTrue($codes->contains($this->availableUnit()->code));

        $unit = $this->availableUnit();
        $unit->forceFill(['tour_images' => [['url' => '/img/tour.jpg', 'caption' => 'Living', 'is_360' => true]]])->save();
        $this->get("/units/{$unit->id}")->assertOk()->assertSee('جولة افتراضية', false)->assertSee('360', false);
    }

    public function test_online_reservation_holds_unit_with_deposit_and_lead(): void
    {
        $unit = $this->availableUnit();
        $expectedDeposit = $unit->depositAmount();

        $res = $this->postJson("/units/{$unit->id}/reserve", [
            'name' => 'Online Buyer', 'phone' => '+201000000000', 'email' => 'buyer@example.com',
        ])->assertCreated();

        $this->assertEqualsWithDelta($expectedDeposit, (float) $res->json('depositAmount'), 0.01);
        $res->assertJsonPath('payment.gateway', 'manual');
        $this->assertNotEmpty($res->json('payment.reference'));
        $this->assertSame('reserved', $unit->fresh()->status);

        $reservation = Reservation::findOrFail($res->json('reservationId'));
        $this->assertSame('online', $reservation->source);
        $this->assertSame('unpaid', $reservation->deposit_status);
        $this->assertTrue($reservation->hold_expires_at->isFuture());
        $this->assertDatabaseHas('crm_leads', ['email' => 'buyer@example.com', 'source' => 'online-booking']);

        // Second buyer cannot take the held unit.
        $this->postJson("/units/{$unit->id}/reserve", ['name' => 'Late', 'phone' => '1'])
            ->assertStatus(422);
    }

    public function test_staff_confirms_deposit_and_hold_extends(): void
    {
        $unit = $this->availableUnit();
        $id = $this->postJson("/units/{$unit->id}/reserve", ['name' => 'B', 'phone' => '1'])
            ->assertCreated()->json('reservationId');

        $this->actingAs($this->staff('admin'));
        $this->api('POST', "/erp/api/real-estate/reservations/{$id}/deposit-paid", ['method' => 'transfer'])
            ->assertOk()->assertJsonPath('depositStatus', 'paid');
        $r = Reservation::findOrFail($id);
        $this->assertNotNull($r->deposit_paid_at);
        $this->assertTrue($r->hold_expires_at->gt(now()->addDays(7)));
    }

    public function test_unpaid_hold_expires_and_releases_unit(): void
    {
        $unit = $this->availableUnit();
        $id = $this->postJson("/units/{$unit->id}/reserve", ['name' => 'B', 'phone' => '1'])
            ->assertCreated()->json('reservationId');
        Reservation::whereKey($id)->update(['hold_expires_at' => now()->subHour()]);

        $this->assertSame(1, Reservation::expireDueHolds());
        $this->assertSame('expired', Reservation::findOrFail($id)->status);
        $this->assertSame('available', $unit->fresh()->status);
    }

    public function test_unpublished_unit_is_hidden(): void
    {
        $unit = $this->availableUnit();
        $unit->forceFill(['published_online' => false])->save();
        $this->get("/units/{$unit->id}")->assertNotFound();
        $codes = collect($this->getJson('/units/plan-data')->json('floors'))
            ->flatMap(fn ($f) => collect($f['units'])->pluck('code'));
        $this->assertFalse($codes->contains($unit->code));
    }
}
