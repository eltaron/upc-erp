<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DailyReport;
use App\Models\Employee;
use App\Models\Project;
use App\Models\SyncOperation;
use App\Models\Task;
use Tests\TestCase;

/** Sprint 10: worker/engineer PWA offline queue sync. */
class PwaOfflineTest extends TestCase
{
    private function op(string $id, string $type, array $payload = []): array
    {
        return ['clientOpId' => $id, 'type' => $type, 'occurredAt' => now()->toIso8601String(), 'payload' => $payload];
    }

    public function test_bootstrap_returns_own_employee_and_tasks(): void
    {
        $this->actingAs($this->staff('worker'));
        $res = $this->api('GET', '/erp/api/pwa/bootstrap')->assertOk();
        $this->assertSame('worker', $res->json('employee.workforceType'));
        $this->assertIsArray($res->json('tasks'));
    }

    public function test_offline_check_in_with_gps_then_idempotent_replay(): void
    {
        $this->actingAs($this->staff('engineer'));
        $employee = Employee::where('user_id', $this->staff('engineer')->id)->firstOrFail();
        $date = now()->subDays(30)->toDateString();
        $batch = ['operations' => [$this->op('op-checkin-1', 'attendance.check_in', [
            'date' => $date, 'time' => '07:05', 'lat' => 30.0444, 'lng' => 31.2357, 'accuracy' => 12,
        ])]];

        $this->api('POST', '/erp/api/pwa/sync', $batch)->assertOk()
            ->assertJsonPath('results.0.status', 'applied')
            ->assertJsonPath('results.0.duplicate', false);

        $row = Attendance::where('employee_id', $employee->id)->whereDate('date', $date)->firstOrFail();
        $this->assertSame('pwa', $row->source);
        $this->assertEqualsWithDelta(30.0444, (float) $row->check_in_lat, 0.0001);
        $this->assertSame(12, $row->gps_accuracy_m);

        // Replay (Background Sync retry) must not duplicate or overwrite.
        $batch['operations'][0]['payload']['time'] = '09:00';
        $this->api('POST', '/erp/api/pwa/sync', $batch)->assertOk()
            ->assertJsonPath('results.0.duplicate', true);
        $this->assertSame(1, SyncOperation::where('client_op_id', 'op-checkin-1')->count());
        $this->assertStringStartsWith('07:05', (string) $row->fresh()->check_in);
    }

    public function test_offline_task_complete_create_and_daily_report(): void
    {
        $this->actingAs($this->staff('worker'));
        $employee = Employee::where('code', 'WF-W01')->firstOrFail();
        $task = Task::create(['title' => 'Offline task', 'employee_id' => $employee->id, 'status' => 'todo']);
        $project = Project::firstOrFail();

        $res = $this->api('POST', '/erp/api/pwa/sync', ['operations' => [
            $this->op('op-task-done', 'task.complete', ['taskId' => $task->id, 'notes' => 'done offline']),
            $this->op('op-task-new', 'task.create', ['title' => 'Follow up formwork', 'priority' => 'high']),
            $this->op('op-report', 'daily_report.create', [
                'projectId' => $project->id, 'work' => 'Slab casting', 'progress' => 40,
                'workforceBreakdown' => ['worker' => 8, 'technician' => 2],
            ]),
        ]])->assertOk();

        $this->assertSame(['applied', 'applied', 'applied'], collect($res->json('results'))->pluck('status')->all());
        $this->assertSame('done', $task->fresh()->status);
        $this->assertDatabaseHas('tasks', ['title' => 'Follow up formwork', 'employee_id' => $employee->id]);
        $report = DailyReport::where('work', 'Slab casting')->firstOrFail();
        $this->assertSame(10, $report->manpower);
    }

    public function test_cannot_complete_another_employees_task_and_rejection_is_logged(): void
    {
        $this->actingAs($this->staff('worker'));
        $other = Employee::where('code', 'WF-W02')->firstOrFail();
        $task = Task::create(['title' => 'Not mine', 'employee_id' => $other->id, 'status' => 'todo']);

        $this->api('POST', '/erp/api/pwa/sync', ['operations' => [
            $this->op('op-foreign', 'task.complete', ['taskId' => $task->id]),
        ]])->assertOk()->assertJsonPath('results.0.status', 'rejected');
        $this->assertSame('todo', $task->fresh()->status);
        $this->assertDatabaseHas('sync_operations', ['client_op_id' => 'op-foreign', 'status' => 'rejected']);
    }

    public function test_unlinked_account_is_refused(): void
    {
        $this->actingAs($this->staff('sales'));
        $this->api('GET', '/erp/api/pwa/bootstrap')->assertForbidden();
        $this->api('POST', '/erp/api/pwa/sync', ['operations' => [
            $this->op('op-x', 'task.create', ['title' => 'x']),
        ]])->assertForbidden();
    }

    public function test_manifest_and_service_worker_include_offline_queue(): void
    {
        $this->get('/manifest.webmanifest')->assertOk()->assertSee('my-work', false);
        $this->get('/sw.js')->assertOk()->assertSee('upc-offline-sync', false)
            ->assertSee('offline-queue.js', false);
    }
}
