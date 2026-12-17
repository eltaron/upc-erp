<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentMaintenanceSchedule;
use Tests\TestCase;

/** Sprint 13: equipment GPS + preventive maintenance. */
class EquipmentTrackingTest extends TestCase
{
    private function equipment(): Equipment
    {
        return Equipment::firstOrFail();
    }

    public function test_staff_ping_updates_last_position_and_history(): void
    {
        $e = $this->equipment();
        $this->actingAs($this->staff('admin'));
        $this->api('POST', "/erp/api/equipment/{$e->id}/ping", [
            'lat' => 26.2172, 'lng' => 50.1971, 'speedKmh' => 0, 'operatingHours' => 1200,
        ])->assertOk();

        $fresh = $e->fresh();
        $this->assertEqualsWithDelta(26.2172, (float) $fresh->last_lat, 0.0001);
        $this->assertSame(1200.0, (float) $fresh->operating_hours);
        $this->assertNotNull($fresh->last_ping_at);

        $map = $this->api('GET', '/erp/api/equipment/map-data')->assertOk()->json('data');
        $row = collect($map)->firstWhere('id', $e->id);
        $this->assertEqualsWithDelta(50.1971, $row['lng'], 0.0001);

        $history = $this->api('GET', "/erp/api/equipment/{$e->id}/history")->assertOk()->json('data');
        $this->assertCount(1, $history);
    }

    public function test_device_ping_requires_key_and_known_device(): void
    {
        $e = $this->equipment();
        $e->forceFill(['gps_device_id' => 'TRK-001'])->save();
        config(['saas.equipment.gps_key' => 'test-device-key']);

        $this->postJson('/gps/ping', ['deviceId' => 'TRK-001', 'lat' => 1, 'lng' => 2])
            ->assertUnauthorized();
        $this->withHeader('X-Device-Key', 'test-device-key')
            ->postJson('/gps/ping', ['deviceId' => 'UNKNOWN', 'lat' => 1, 'lng' => 2])
            ->assertNotFound();
        $this->withHeader('X-Device-Key', 'test-device-key')
            ->postJson('/gps/ping', ['deviceId' => 'TRK-001', 'lat' => 26.2, 'lng' => 50.1, 'operatingHours' => 1300])
            ->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(1300.0, (float) $e->fresh()->operating_hours);
    }

    public function test_preventive_schedule_due_by_days_and_hours(): void
    {
        $e = $this->equipment();
        $e->forceFill(['operating_hours' => 1000])->save();
        $this->actingAs($this->staff('admin'));

        $byDays = $this->api('POST', '/erp/api/equipment/schedules', [
            'equipmentId' => $e->id, 'title' => 'Oil change', 'intervalDays' => 30,
            'lastDoneOn' => now()->subDays(31)->toDateString(),
        ])->assertCreated()->assertJsonPath('due', true);

        $byHours = $this->api('POST', '/erp/api/equipment/schedules', [
            'equipmentId' => $e->id, 'title' => 'Hydraulic service', 'intervalHours' => 250,
            'lastDoneHours' => 800,
        ])->assertCreated();
        // next due at 1050h, current 1000h → not due yet
        $this->assertFalse($byHours->json('due'));
        $this->assertSame(1050.0, (float) $byHours->json('nextDueHours'));

        // Operating hours advance past the threshold via a ping → due.
        $this->api('POST', "/erp/api/equipment/{$e->id}/ping", [
            'lat' => 26.2, 'lng' => 50.1, 'operatingHours' => 1060,
        ])->assertOk();
        $alerts = $this->api('GET', '/erp/api/equipment/alerts')->assertOk();
        $titles = collect($alerts->json('maintenance'))->pluck('title');
        $this->assertTrue($titles->contains('Oil change'));
        $this->assertTrue($titles->contains('Hydraulic service'));
    }

    public function test_completing_work_order_rolls_schedule_forward(): void
    {
        $e = $this->equipment();
        $this->actingAs($this->staff('admin'));
        $scheduleId = $this->api('POST', '/erp/api/equipment/schedules', [
            'equipmentId' => $e->id, 'title' => 'Filters', 'intervalDays' => 90,
            'lastDoneOn' => now()->subDays(100)->toDateString(),
        ])->assertCreated()->json('id');

        $orderId = $this->api('POST', '/erp/api/equipment/work-orders', [
            'equipmentId' => $e->id, 'scheduleId' => $scheduleId, 'title' => 'Replace filters',
        ])->assertCreated()->json('id');

        $res = $this->api('POST', "/erp/api/equipment/work-orders/{$orderId}/complete", ['cost' => 450])
            ->assertOk()->assertJsonPath('status', 'done');
        $this->assertSame(now()->addDays(90)->toDateString(), $res->json('nextDueOn'));
        $this->assertFalse(EquipmentMaintenanceSchedule::findOrFail($scheduleId)->isDue());

        $this->api('POST', "/erp/api/equipment/work-orders/{$orderId}/complete")->assertStatus(422);
    }

    public function test_stale_gps_alert(): void
    {
        $e = $this->equipment();
        $e->forceFill(['gps_device_id' => 'TRK-STALE', 'last_ping_at' => now()->subDays(3)])->save();
        $this->actingAs($this->staff('admin'));
        $alerts = $this->api('GET', '/erp/api/equipment/alerts')->assertOk();
        $this->assertTrue(collect($alerts->json('staleGps'))->pluck('code')->contains($e->code));
    }
}
