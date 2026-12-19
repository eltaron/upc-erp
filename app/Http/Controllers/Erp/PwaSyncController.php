<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailyReport;
use App\Models\Employee;
use App\Models\SyncOperation;
use App\Models\Task;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sprint 10 — offline sync API for the worker/engineer PWA.
 *
 * The device queues operations in IndexedDB while offline (see
 * public/assets/js/offline-queue.js) and posts them here when connectivity
 * returns (online event / Background Sync). Every operation carries a
 * client-generated UUID; the sync_operations ledger makes replays safe —
 * a repeated UUID returns the original result with duplicate=true and is
 * never applied twice. All operations act only on the signed-in user's own
 * employee record, inside their tenant.
 */
class PwaSyncController extends Controller
{
    private function guardPlan(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('pwa') && ! $tenant->entitledTo('workforce')) {
            abort(403, tr('تطبيق العمال غير مشمول في خطة الاشتراك الحالية', 'The worker PWA is not included in your current plan'));
        }
    }

    private function myEmployee(Request $request): Employee
    {
        $this->guardPlan();
        $employee = Employee::query()->where('user_id', $request->user()->id)->first();
        abort_unless($employee, 403, tr('حسابك غير مرتبط بسجل موظف', 'Your account is not linked to an employee record'));

        return $employee;
    }

    /** Everything the offline shell needs to render "my work" without network. */
    public function bootstrap(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);
        $today = now()->toDateString();
        $attendance = Attendance::query()->where('employee_id', $e->id)->whereDate('date', $today)->first();

        return response()->json([
            'employee' => ['id' => $e->id, 'name' => $e->name, 'workforceType' => $e->workforce_type, 'trade' => $e->trade],
            'serverTime' => now()->toIso8601String(),
            'attendanceToday' => $attendance ? [
                'date' => $today, 'checkIn' => $attendance->check_in, 'checkOut' => $attendance->check_out,
                'status' => $attendance->status,
            ] : null,
            'tasks' => Task::query()->where('employee_id', $e->id)->where('status', '!=', 'done')
                ->orderBy('due_date')->limit(100)->get()
                ->map(fn ($t) => ['id' => $t->id, 'title' => $t->title, 'status' => $t->status,
                    'priority' => $t->priority, 'dueDate' => $t->due_date?->toDateString(), 'projectId' => $t->project_id])->values(),
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $employee = $this->myEmployee($request);
        $data = $request->validate([
            'operations' => 'required|array|min:1|max:200',
            'operations.*.clientOpId' => 'required|string|max:64',
            'operations.*.type' => 'required|string|in:'.implode(',', SyncOperation::TYPES),
            'operations.*.occurredAt' => 'nullable|date',
            'operations.*.payload' => 'nullable|array',
        ]);

        $results = [];
        foreach ($data['operations'] as $op) {
            $results[] = $this->apply($request, $employee, $op);
        }

        return response()->json(['results' => $results, 'serverTime' => now()->toIso8601String()]);
    }

    private function apply(Request $request, Employee $employee, array $op): array
    {
        $tenantId = app(TenantContext::class)->id();
        $existing = SyncOperation::query()
            ->where('user_id', $request->user()->id)
            ->where('client_op_id', $op['clientOpId'])->first();
        if ($existing) {
            return ['clientOpId' => $op['clientOpId'], 'status' => $existing->status,
                'duplicate' => true, 'result' => $existing->result];
        }

        try {
            $result = DB::transaction(fn () => match ($op['type']) {
                'attendance.check_in' => $this->punch($employee, $op, true),
                'attendance.check_out' => $this->punch($employee, $op, false),
                'task.complete' => $this->completeTask($employee, $op),
                'task.create' => $this->createTask($employee, $op),
                'daily_report.create' => $this->createDailyReport($request, $employee, $op),
            });
            $status = 'applied';
        } catch (ValidationException $e) {
            $result = ['errors' => $e->errors()];
            $status = 'rejected';
        }

        SyncOperation::create([
            'tenant_id' => $tenantId, 'user_id' => $request->user()->id, 'employee_id' => $employee->id,
            'client_op_id' => $op['clientOpId'], 'type' => $op['type'], 'payload' => $op['payload'] ?? null,
            'status' => $status, 'result' => $result,
            'occurred_at' => isset($op['occurredAt']) ? Carbon::parse($op['occurredAt']) : null,
            'applied_at' => now(),
        ]);

        return ['clientOpId' => $op['clientOpId'], 'status' => $status, 'duplicate' => false, 'result' => $result];
    }

    private function punch(Employee $employee, array $op, bool $in): array
    {
        $p = $op['payload'] ?? [];
        $when = isset($op['occurredAt']) ? Carbon::parse($op['occurredAt']) : now();
        $date = $p['date'] ?? $when->toDateString();
        $time = $p['time'] ?? $when->format('H:i');
        abort_unless(preg_match('/^\d{2}:\d{2}$/', (string) $time), 422);

        $row = Attendance::query()->where('employee_id', $employee->id)->whereDate('date', $date)->first()
            ?? new Attendance(['employee_id' => $employee->id, 'date' => $date]);
        if ($row->exists && $row->approval_status === 'locked') {
            throw ValidationException::withMessages(['attendance' => tr('الحضور مقفل للرواتب', 'Attendance is locked for payroll')]);
        }
        $assignment = $employee->currentAssignment($date);
        $fill = [
            'source' => 'pwa',
            'project_id' => $p['projectId'] ?? $assignment?->project_id ?? $row->project_id,
            'shift_id' => $assignment?->shift_id ?? $employee->shift_id ?? $row->shift_id,
            'status' => $row->status ?: 'present',
            $in ? 'check_in' : 'check_out' => $time,
        ];
        // GPS capture (optional — device may deny location)
        foreach (['lat', 'lng'] as $axis) {
            if (isset($p[$axis]) && is_numeric($p[$axis])) {
                $fill[($in ? 'check_in_' : 'check_out_').$axis] = (float) $p[$axis];
            }
        }
        if (isset($p['accuracy']) && is_numeric($p['accuracy'])) {
            $fill['gps_accuracy_m'] = (int) $p['accuracy'];
        }
        $row->forceFill($fill)->save();

        return ['attendanceId' => $row->id, 'date' => $date,
            'checkIn' => $row->check_in, 'checkOut' => $row->check_out, 'status' => $row->status];
    }

    private function completeTask(Employee $employee, array $op): array
    {
        $p = $op['payload'] ?? [];
        $task = Task::query()->where('employee_id', $employee->id)->find($p['taskId'] ?? null);
        if (! $task) {
            throw ValidationException::withMessages(['taskId' => tr('المهمة غير موجودة أو ليست لك', 'Task not found or not yours')]);
        }
        $task->forceFill(['status' => 'done', 'completion_notes' => $p['notes'] ?? $task->completion_notes])->save();

        return ['taskId' => $task->id, 'status' => 'done'];
    }

    private function createTask(Employee $employee, array $op): array
    {
        $p = $op['payload'] ?? [];
        if (empty($p['title'])) {
            throw ValidationException::withMessages(['title' => tr('عنوان المهمة مطلوب', 'Task title is required')]);
        }
        $task = Task::create([
            'title' => mb_substr((string) $p['title'], 0, 255),
            'employee_id' => $employee->id,
            'project_id' => $p['projectId'] ?? null,
            'due_date' => $p['dueDate'] ?? null,
            'priority' => in_array($p['priority'] ?? 'medium', ['low', 'medium', 'high'], true) ? $p['priority'] : 'medium',
            'status' => 'todo',
        ]);

        return ['taskId' => $task->id];
    }

    private function createDailyReport(Request $request, Employee $employee, array $op): array
    {
        $p = $op['payload'] ?? [];
        if (empty($p['projectId'])) {
            throw ValidationException::withMessages(['projectId' => tr('المشروع مطلوب للتقرير اليومي', 'Project is required for a daily report')]);
        }
        $report = DailyReport::create([
            'date' => $p['date'] ?? now()->toDateString(),
            'project_id' => (int) $p['projectId'],
            'engineer_id' => $request->user()->id,
            'work' => $p['work'] ?? null,
            'issues' => $p['issues'] ?? null,
            'weather' => $p['weather'] ?? null,
            'progress' => isset($p['progress']) ? max(0, min(100, (int) $p['progress'])) : null,
            'workforce_breakdown' => $p['workforceBreakdown'] ?? null,
        ]);

        return ['dailyReportId' => $report->id];
    }
}
