<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\MaintenanceRequest;
use App\Models\SaleContract;
use App\Models\Unit;
use App\Models\Warranty;
use Tests\TestCase;

/** Sprint 12: after-sales maintenance + warranties. */
class MaintenanceTest extends TestCase
{
    private function ownedUnit(): Unit
    {
        $sale = $this->client()->saleContracts()->where('status', '!=', 'cancelled')->firstOrFail();

        return Unit::findOrFail($sale->unit_id);
    }

    public function test_owner_opens_request_under_warranty_with_sla(): void
    {
        $unit = $this->ownedUnit();
        Warranty::create(['unit_id' => $unit->id, 'client_id' => $this->client()->id, 'scope' => 'mep',
            'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addYear()->toDateString(),
            'status' => 'active']);

        $this->actingAs($this->client(), 'client');
        $res = $this->api('POST', '/portal/api/maintenance', [
            'unitId' => $unit->id, 'category' => 'hvac', 'priority' => 'urgent',
            'title' => 'AC not cooling', 'description' => 'Living room unit',
        ])->assertCreated();

        $res->assertJsonPath('underWarranty', true)->assertJsonPath('status', 'open');
        $row = MaintenanceRequest::findOrFail($res->json('id'));
        $this->assertTrue($row->sla_due_at->between(now()->addHours(3), now()->addHours(5))); // urgent = 4h
        $this->assertSame(1, $row->updates()->count()); // system timeline entry
    }

    public function test_owner_cannot_request_for_unit_they_do_not_own(): void
    {
        $foreign = Unit::whereNotIn('id', $this->client()->saleContracts()->pluck('unit_id'))->firstOrFail();
        $this->actingAs($this->client(), 'client');
        $this->api('POST', '/portal/api/maintenance', ['unitId' => $foreign->id, 'title' => 'x'])
            ->assertForbidden();
    }

    public function test_staff_assigns_technician_resolves_and_owner_rates(): void
    {
        $unit = $this->ownedUnit();
        $this->actingAs($this->client(), 'client');
        $id = $this->api('POST', '/portal/api/maintenance', [
            'unitId' => $unit->id, 'category' => 'plumbing', 'title' => 'Leak',
        ])->assertCreated()->json('id');

        // Rating before resolution is refused.
        $this->api('POST', "/portal/api/maintenance/{$id}/rate", ['rating' => 5])->assertStatus(422);

        $technician = Employee::where('workforce_type', 'technician')->firstOrFail();
        $this->flushSession();
        $this->actingAs($this->staff('admin'), 'web');
        $this->api('POST', "/erp/api/maintenance/{$id}/assign", ['technicianId' => $technician->id])
            ->assertOk()->assertJsonPath('status', 'assigned')
            ->assertJsonPath('technician.id', $technician->id);
        $this->api('POST', "/erp/api/maintenance/{$id}/status", ['status' => 'in_progress'])->assertOk();
        $this->api('POST', "/erp/api/maintenance/{$id}/status", ['status' => 'resolved', 'note' => 'Fixed valve'])
            ->assertOk()->assertJsonPath('status', 'resolved');

        // Illegal jump resolved -> assigned is rejected by the model.
        $this->api('POST', "/erp/api/maintenance/{$id}/status", ['status' => 'assigned'])->assertStatus(422);

        $this->flushSession();
        $this->actingAs($this->client(), 'client');
        $this->api('POST', "/portal/api/maintenance/{$id}/rate", ['rating' => 5, 'comment' => 'Fast'])
            ->assertOk()->assertJsonPath('satisfactionRating', 5);
        $show = $this->api('GET', "/portal/api/maintenance/{$id}")->assertOk();
        $this->assertGreaterThanOrEqual(4, count($show->json('timeline')));
    }

    public function test_expired_warranty_means_not_covered_and_sla_breach_flag(): void
    {
        $unit = $this->ownedUnit();
        Warranty::create(['unit_id' => $unit->id, 'scope' => 'general',
            'starts_on' => now()->subYears(2)->toDateString(), 'ends_on' => now()->subDay()->toDateString(),
            'status' => 'active']);

        $this->actingAs($this->client(), 'client');
        $id = $this->api('POST', '/portal/api/maintenance', [
            'unitId' => $unit->id, 'title' => 'Paint cracks', 'priority' => 'low',
        ])->assertCreated()->assertJsonPath('underWarranty', false)->json('id');

        MaintenanceRequest::whereKey($id)->update(['sla_due_at' => now()->subHour()]);
        $this->flushSession();
        $this->actingAs($this->staff('admin'), 'web');
        $list = $this->api('GET', '/erp/api/maintenance')->assertOk();
        $this->assertGreaterThanOrEqual(1, $list->json('summary.slaBreached'));
    }

    public function test_staff_creates_warranty(): void
    {
        $unit = Unit::firstOrFail();
        $this->actingAs($this->staff('admin'), 'web');
        $this->api('POST', '/erp/api/maintenance/warranties', [
            'unitId' => $unit->id, 'scope' => 'structure',
            'startsOn' => now()->toDateString(), 'endsOn' => now()->addYears(10)->toDateString(),
        ])->assertCreated()->assertJsonPath('scope', 'structure');
        $this->assertNotNull(Warranty::covering($unit->id, 'structure'));
    }
}
