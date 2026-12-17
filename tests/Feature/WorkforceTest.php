<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Crew;
use App\Models\CustodyRecord;
use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Plan;
use App\Models\Shift;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Sprint 8: workforce module — engineers, workers, technicians. */
class WorkforceTest extends TestCase
{
    private function emp(string $code): Employee
    {
        return Employee::where('code', $code)->firstOrFail();
    }

    public function test_seeded_workforce_types_and_directory_filter(): void
    {
        $this->actingAs($this->staff('admin'));
        $this->assertSame(2, Employee::where('workforce_type', 'engineer')->count());
        $this->assertSame(3, Employee::where('workforce_type', 'technician')->count());
        $this->assertSame(4, Employee::where('workforce_type', 'worker')->count());

        $workers = $this->api('GET', '/erp/api/workforce/employees?type=worker')->assertOk()->json('data');
        $this->assertCount(4, $workers);
        $this->assertSame('daily', $workers[0]['employmentType']);

        $hvac = $this->api('GET', '/erp/api/workforce/employees?trade=HVAC')->assertOk()->json('data');
        $this->assertNotEmpty($hvac);
        foreach ($hvac as $row) {
            $this->assertSame('HVAC', $row['trade']);
        }

        $projectId = EmployeeAssignment::where('status', 'active')->value('project_id');
        $onSite = $this->api('GET', "/erp/api/workforce/employees?projectId={$projectId}")->assertOk()->json('data');
        $this->assertGreaterThanOrEqual(7, count($onSite));
    }

    public function test_assignment_overlap_is_rejected(): void
    {
        $worker = $this->emp('WF-W01');
        $this->expectException(ValidationException::class);
        EmployeeAssignment::create([
            'employee_id' => $worker->id, 'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(10)->toDateString(), 'status' => 'active',
        ]);
    }

    public function test_attendance_computes_late_and_overtime(): void
    {
        $shift = Shift::where('code', 'DAY')->firstOrFail();
        $worker = $this->emp('WF-W02');
        $row = Attendance::create([
            'employee_id' => $worker->id, 'date' => now()->subDays(20)->toDateString(),
            'status' => 'late', 'check_in' => '07:40', 'check_out' => '16:00',
            'shift_id' => $shift->id, 'source' => 'manual',
        ]);
        // 07:00 start + 10 grace → 30 late; worked 500; overtime after 480 → 20.
        $this->assertSame(30, $row->late_minutes);
        $this->assertSame(500, $row->worked_minutes);
        $this->assertSame(20, $row->overtime_minutes);
    }

    public function test_night_shift_wraps_past_midnight(): void
    {
        $night = Shift::where('code', 'NIGHT')->firstOrFail();
        $this->assertTrue($night->is_night);
        $this->assertSame(480, $night->scheduledMinutes());
        $worker = $this->emp('WF-W03');
        $row = Attendance::create([
            'employee_id' => $worker->id, 'date' => now()->subDays(21)->toDateString(),
            'status' => 'present', 'check_in' => '19:05', 'check_out' => '03:30',
            'shift_id' => $night->id, 'source' => 'self',
        ]);
        $this->assertSame(0, $row->late_minutes);
        $this->assertSame(505, $row->worked_minutes);
        $this->assertSame(25, $row->overtime_minutes);
    }

    public function test_approval_flow_locks_attendance_for_payroll(): void
    {
        $this->actingAs($this->staff('admin'));
        $row = Attendance::where('approval_status', 'draft')->firstOrFail();

        $this->api('POST', "/erp/api/workforce/attendance/{$row->id}/lock")->assertStatus(422);
        $this->api('POST', "/erp/api/workforce/attendance/{$row->id}/approve")
            ->assertOk()->assertJsonPath('approvalStatus', 'approved');
        $this->api('POST', "/erp/api/workforce/attendance/{$row->id}/lock")
            ->assertOk()->assertJsonPath('approvalStatus', 'locked');

        $this->expectException(ValidationException::class);
        $row->fresh()->update(['check_in' => '08:00']);
    }

    public function test_supervisor_bulk_attendance_and_own_reports_only(): void
    {
        // site engineer EMP-003 supervises nobody; HR can record for anyone.
        $crew = Crew::where('code', 'CRW-01')->firstOrFail();
        $date = now()->addDay()->toDateString();

        $this->actingAs($this->staff('engineer'));
        $this->api('POST', '/erp/api/workforce/attendance/bulk', [
            'date' => $date, 'crewId' => $crew->id, 'status' => 'present',
            'checkIn' => '07:00', 'checkOut' => '15:00',
        ])->assertForbidden();

        $this->actingAs($this->staff('hr'));
        $res = $this->api('POST', '/erp/api/workforce/attendance/bulk', [
            'date' => $date, 'crewId' => $crew->id, 'status' => 'present',
            'checkIn' => '07:00', 'checkOut' => '16:00',
        ])->assertOk();
        $this->assertGreaterThanOrEqual(7, $res->json('saved'));
        $this->assertSame(60, $res->json('data.0.overtimeMinutes'));
    }

    public function test_supervisor_approves_direct_reports_only(): void
    {
        // Link a supervisor account: EMP-012 leads the crew / supervises workers.
        $supervisor = $this->emp('EMP-012');
        $user = User::create([
            'name' => 'Crew Supervisor', 'email' => 'supervisor-test@example.com',
            'password' => bcrypt('secret-password'), 'tenant_id' => 1,
            'role_id' => $this->staff('engineer')->role_id,
        ]);
        $supervisor->forceFill(['user_id' => $user->id])->save();

        $report = Attendance::where('employee_id', $this->emp('WF-W01')->id)
            ->where('approval_status', 'draft')->firstOrFail();
        $outsider = Attendance::create([
            'employee_id' => $this->emp('EMP-005')->id, 'date' => now()->toDateString(),
            'status' => 'present', 'check_in' => '07:00', 'check_out' => '15:00',
        ]);

        $this->actingAs($user);
        $this->api('POST', "/erp/api/workforce/attendance/{$report->id}/approve")->assertOk();
        $this->api('POST', "/erp/api/workforce/attendance/{$outsider->id}/approve")->assertForbidden();

        // Leave decision for a direct report works too.
        $leave = LeaveRequest::create([
            'employee_id' => $this->emp('WF-W01')->id, 'type' => 'annual',
            'from_date' => now()->addDays(5)->toDateString(), 'to_date' => now()->addDays(6)->toDateString(),
            'days' => 2, 'status' => 'pending',
        ]);
        $this->api('POST', "/erp/api/workforce/leaves/{$leave->id}/decide", ['decision' => 'approved'])
            ->assertOk()->assertJsonPath('status', 'approved');
    }

    public function test_task_assignment_and_completion_flow(): void
    {
        $this->actingAs($this->staff('worker')); // linked to WF-W01
        $mine = $this->api('GET', '/erp/api/workforce/me/tasks')->assertOk()->json('data');
        $this->assertNotEmpty($mine); // crew task reaches crew members

        $task = Task::whereNotNull('crew_id')->firstOrFail();
        $this->api('POST', "/erp/api/workforce/tasks/{$task->id}/complete", [
            'completionNotes' => 'Done and inspected.',
        ])->assertOk()->assertJsonPath('status', 'done');
        $this->assertNotNull($task->fresh()->completed_at);

        // A task assigned to someone else cannot be completed by the worker.
        $other = Task::create([
            'title' => 'Other person task', 'employee_id' => $this->emp('EMP-005')->id,
            'status' => 'todo', 'priority' => 'low',
        ]);
        $this->api('POST', "/erp/api/workforce/tasks/{$other->id}/complete")->assertForbidden();
    }

    public function test_custody_overdue_list_and_return(): void
    {
        $this->actingAs($this->staff('admin'));
        $overdue = $this->api('GET', '/erp/api/workforce/custody/overdue')->assertOk();
        $this->assertGreaterThanOrEqual(1, $overdue->json('count'));
        $id = $overdue->json('data.0.id');

        $this->api('POST', "/erp/api/workforce/custody/{$id}/return", ['conditionIn' => 'good'])
            ->assertOk()->assertJsonPath('status', 'returned');
        $this->api('POST', "/erp/api/workforce/custody/{$id}/return")->assertStatus(422);
        $this->assertSame('returned', CustodyRecord::find($id)->displayStatus());
    }

    public function test_self_service_is_strictly_own_records(): void
    {
        $this->actingAs($this->staff('worker'));
        $me = $this->api('GET', '/erp/api/workforce/me')->assertOk();
        $this->assertSame('WF-W01', $me->json('employee.code'));

        $custody = $this->api('GET', '/erp/api/workforce/me/custody')->assertOk()->json('data');
        foreach ($custody as $row) {
            $this->assertSame($this->emp('WF-W01')->id, CustodyRecord::find($row['id'])->employee_id);
        }

        $leaves = $this->api('GET', '/erp/api/workforce/me/leaves')->assertOk();
        $this->assertArrayHasKey('balance', $leaves->json());

        $this->api('POST', '/erp/api/workforce/me/leaves', [
            'type' => 'annual', 'from' => now()->addDays(10)->toDateString(),
            'to' => now()->addDays(12)->toDateString(),
        ])->assertCreated()->assertJsonPath('days', 3);
        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $this->emp('WF-W01')->id, 'status' => 'pending', 'days' => 3,
        ]);

        // Unlinked account gets a clear refusal, not someone else's data.
        $this->actingAs($this->staff('sales'));
        $this->api('GET', '/erp/api/workforce/me')->assertForbidden();
    }

    public function test_self_check_in_out(): void
    {
        $this->actingAs($this->staff('engineer')); // EMP-003, no attendance today
        $this->api('POST', '/erp/api/workforce/me/check-in', ['time' => '07:20'])
            ->assertOk()->assertJsonPath('source', 'self')->assertJsonPath('lateMinutes', 10);
        $this->api('POST', '/erp/api/workforce/me/check-out', ['time' => '16:00'])
            ->assertOk()->assertJsonPath('workedMinutes', 520);
    }

    public function test_payroll_feed_math_and_apply_leaves_salaried_untouched(): void
    {
        $this->actingAs($this->staff('admin'));
        $month = now()->format('Y-m');
        $feed = $this->api('GET', "/erp/api/workforce/payroll-feed?month={$month}")->assertOk()->json('data');
        $this->assertCount(4, $feed); // only the daily-rate workers

        $w01 = collect($feed)->firstWhere('code', 'WF-W01');
        // 6 approved days seeded (today is draft) at 180/day + overtime 25min/day
        // at (180/8)*1.5 per hour. Days may straddle month boundary; recompute
        // from approved rows instead of assuming.
        $approved = Attendance::where('employee_id', $this->emp('WF-W01')->id)
            ->whereIn('approval_status', ['approved', 'locked'])
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->get();
        $expectedBasic = round($approved->count() * 180, 2);
        $expectedOt = round($approved->sum('overtime_minutes') / 60 * (180 / 8) * 1.5, 2);
        $this->assertEqualsWithDelta($expectedBasic, $w01['basic'], 0.01);
        $this->assertEqualsWithDelta($expectedOt, $w01['overtime'], 0.01);

        $run = PayrollRun::create(['month' => $month, 'status' => 'draft']);
        $salaried = PayrollItem::create([
            'payroll_run_id' => $run->id, 'employee_id' => $this->emp('EMP-003')->id,
            'basic' => 9000, 'allowances' => 1000, 'overtime' => 0, 'deductions' => 500, 'net' => 9500,
        ]);
        $this->api('POST', '/erp/api/workforce/payroll-feed/apply', ['runId' => $run->id])
            ->assertOk()->assertJsonPath('applied', 4);
        $this->assertSame(9500.0, (float) $salaried->fresh()->net);
        $this->assertSame(5, PayrollItem::where('payroll_run_id', $run->id)->count());
    }

    public function test_dashboard_kpis(): void
    {
        $this->actingAs($this->staff('admin'));
        $d = $this->api('GET', '/erp/api/workforce/dashboard')->assertOk();
        $this->assertSame(18, $d->json('headcount'));
        $this->assertSame(4, $d->json('byType.worker'));
        $this->assertGreaterThanOrEqual(1, $d->json('overdueCustody'));
        $this->assertGreaterThanOrEqual(1, $d->json('expiringCerts'));
        $this->assertGreaterThan(0, $d->json('attendanceToday.present'));
    }

    public function test_generic_resources_registered_and_validated(): void
    {
        $this->actingAs($this->staff('admin'));
        foreach (['crews', 'crewMembers', 'employeeAssignments', 'shifts', 'employeeSkills', 'custodyRecords'] as $coll) {
            $this->api('GET', "/erp/api/{$coll}")->assertOk();
        }
        // Invalid workforce type is rejected by validation.
        $this->api('POST', '/erp/api/employees', [
            'code' => 'WF-BAD', 'name' => 'Bad', 'workforceType' => 'astronaut',
        ])->assertStatus(422);
    }

    public function test_plan_gating_basic_denied(): void
    {
        $tenant = Tenant::where('slug', 'upc')->firstOrFail();
        $basic = Plan::where('slug', 'basic')->firstOrFail();
        $tenant->subscription->update(['plan_id' => $basic->id]);

        $this->actingAs($this->staff('admin'));
        $this->api('GET', '/erp/api/workforce/dashboard')->assertForbidden();
        $this->api('GET', '/erp/api/crews')->assertForbidden();
    }

    public function test_tenant_isolation_on_workforce_resources(): void
    {
        // Tenant #2 admin must not see tenant #1 crews.
        $code = Artisan::call('saas:provision-tenant', [
            'name' => 'Acme Contracting', 'slug' => 'acme-wf',
            '--admin-email' => 'owner@acme-wf.example',
            '--admin-password' => 'secret-password-1', '--plan' => 'pro',
        ]);
        $this->assertSame(0, $code, Artisan::output());
        $owner = User::withoutTenantScope()->where('email', 'owner@acme-wf.example')->firstOrFail();
        $this->actingAs($owner);
        $crews = $this->withHeaders(['X-Tenant-Slug' => 'acme-wf', 'X-Requested-With' => 'XMLHttpRequest'])
            ->json('GET', '/erp/api/crews')->assertOk()->json();
        $rows = $crews['data'] ?? $crews;
        $this->assertCount(0, $rows);
    }

    public function test_workforce_pages_render(): void
    {
        $this->actingAs($this->staff('admin'));
        foreach (['workforce', 'my-work', 'my-crew', 'crews', 'crew-members', 'assignments', 'shifts', 'employee-skills', 'custody'] as $page) {
            $this->get("/erp/{$page}")->assertOk();
        }
    }
}
