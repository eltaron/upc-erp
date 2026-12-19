<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Crew;
use App\Models\CrewMember;
use App\Models\CustodyRecord;
use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\EmployeeSkill;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Task;
use App\Models\Timesheet;
use App\Saas\TenantContext;
use App\Saas\WorkforcePayroll;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Workforce layer: engineers / supervisors / technicians / workers.
 * Dashboard KPIs, filtered directory, bulk attendance, supervisor
 * approvals (direct reports only), employee self-service (own records
 * only, via the staff account linked to the employee record), custody
 * overdue/return, and the daily/hourly payroll feed.
 */
class WorkforceController extends Controller
{
    /** Plan gate (Sprint 22 strict): workforce is a contracting/combined module; plain HR (employees) does not open it. */
    private function guardPlan(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('workforce')) {
            abort(403, tr('وحدة القوى العاملة غير مشمولة في خطة الاشتراك الحالية', 'The workforce module is not included in your current plan'));
        }
    }

    private function guardManage(Request $request): void
    {
        $this->guardPlan();
        $u = $request->user();
        abort_unless($u->canAccess('workforce') || $u->canAccess('employees')
            || $u->canAccess('attendance') || $u->canAccess('timesheets'), 403);
    }

    private function isHr(Request $request): bool
    {
        $u = $request->user();

        return $u->canAccess('employees') || $u->canAccess('payroll') || $u->canAccess('*');
    }

    /** The employee record linked to the signed-in staff account. */
    private function myEmployee(Request $request): Employee
    {
        $this->guardPlan();
        $employee = Employee::query()->where('user_id', $request->user()->id)->first();
        abort_unless($employee, 403, tr('حسابك غير مرتبط بسجل موظف — اطلب من الموارد البشرية ربطه', 'Your account is not linked to an employee record — ask HR to link it'));

        return $employee;
    }

    /** Employee ids the actor supervises (direct reports + led-crew members). */
    private function supervisedIds(Request $request): array
    {
        $me = Employee::query()->where('user_id', $request->user()->id)->first();
        if (! $me) {
            return [];
        }
        $direct = Employee::query()->where('supervisor_id', $me->id)->pluck('id');
        $crewIds = Crew::query()->where('leader_employee_id', $me->id)->pluck('id');
        $crewMembers = $crewIds->isEmpty() ? collect()
            : CrewMember::query()->whereIn('crew_id', $crewIds)->pluck('employee_id');

        return $direct->merge($crewMembers)->unique()->values()->all();
    }

    /** Supervisor (direct reports only) or HR may approve for this employee. */
    private function guardApprove(Request $request, int $employeeId): void
    {
        $this->guardPlan();
        if ($this->isHr($request)) {
            return;
        }
        abort_unless(in_array($employeeId, $this->supervisedIds($request), true), 403,
            tr('يمكنك الاعتماد لمرؤوسيك المباشرين فقط', 'You can only approve for your direct reports'));
    }

    private function employeePayload(Employee $e): array
    {
        $assignment = $e->currentAssignment();

        return [
            'id' => $e->id, 'code' => $e->code, 'name' => $e->name, 'nameEn' => $e->name_en,
            'workforceType' => $e->workforce_type, 'trade' => $e->trade,
            'employmentType' => $e->employment_type, 'department' => $e->department,
            'position' => $e->position, 'status' => $e->status, 'phone' => $e->phone,
            'supervisorId' => $e->supervisor_id, 'supervisorName' => $e->supervisor?->name,
            'shiftId' => $e->shift_id, 'userId' => $e->user_id,
            'currentProjectId' => $assignment?->project_id, 'currentCrewId' => $assignment?->crew_id,
            'roleOnSite' => $assignment?->role_on_site,
        ];
    }

    /* ------------------------------------------------------------ directory & KPIs */

    /** Filtered workforce directory: ?type=&trade=&status=&projectId=&crewId=&search= */
    public function employees(Request $request): JsonResponse
    {
        $this->guardManage($request);
        $data = $request->validate([
            'type' => 'nullable|string|max:30', 'trade' => 'nullable|string|max:60',
            'status' => 'nullable|string|max:30', 'projectId' => 'nullable|integer',
            'crewId' => 'nullable|integer', 'search' => 'nullable|string|max:100',
        ]);
        $today = now()->toDateString();
        $q = Employee::query()->with('supervisor:id,name')
            ->when($data['type'] ?? null, fn ($q, $v) => $q->where('workforce_type', $v))
            ->when($data['trade'] ?? null, fn ($q, $v) => $q->where('trade', $v))
            ->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($data['search'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$v%")->orWhere('name_en', 'like', "%$v%")->orWhere('code', 'like', "%$v%")))
            ->when($data['projectId'] ?? null, fn ($q, $v) => $q->whereHas('assignments', fn ($a) => $a
                ->where('project_id', $v)->where('status', 'active')->where('starts_on', '<=', $today)
                ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', $today))))
            ->when($data['crewId'] ?? null, fn ($q, $v) => $q->whereHas('crewMemberships', fn ($c) => $c->where('crew_id', $v)))
            ->orderBy('code');

        return response()->json(['data' => $q->get()->map(fn ($e) => $this->employeePayload($e))->values()]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $this->guardManage($request);
        $today = now()->toDateString();
        $active = Employee::query()->where('status', 'active');
        $headcount = (clone $active)->count();
        $byType = (clone $active)->selectRaw('workforce_type, count(*) as c')->groupBy('workforce_type')
            ->pluck('c', 'workforce_type');
        $bySite = EmployeeAssignment::query()->where('status', 'active')
            ->where('starts_on', '<=', $today)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->whereNotNull('project_id')
            ->selectRaw('project_id, count(*) as c')->groupBy('project_id')->pluck('c', 'project_id');
        $attToday = Attendance::query()->whereDate('date', $today)->get();
        $present = $attToday->whereIn('status', ['present', 'late', 'half_day'])->count();

        return response()->json([
            'headcount' => $headcount,
            'byType' => $byType,
            'bySite' => $bySite,
            'attendanceToday' => [
                'recorded' => $attToday->count(), 'present' => $present,
                'late' => $attToday->where('status', 'late')->count(),
                'absent' => $attToday->where('status', 'absent')->count(),
                'percent' => $headcount ? round($present / $headcount * 100, 1) : 0,
            ],
            'openTasks' => Task::query()->whereNotIn('status', ['done', 'cancelled'])
                ->where(fn ($q) => $q->whereNotNull('employee_id')->orWhereNotNull('crew_id'))->count(),
            'overdueTasks' => Task::query()->whereNotIn('status', ['done', 'cancelled'])
                ->whereNotNull('due_date')->where('due_date', '<', $today)->count(),
            'expiringCerts' => EmployeeSkill::query()->where('status', 'active')
                ->whereNotNull('expires_on')->where('expires_on', '<=', now()->addDays(60)->toDateString())->count(),
            'overdueCustody' => CustodyRecord::query()->where('status', 'issued')
                ->whereNotNull('due_on')->where('due_on', '<', $today)->count(),
            'pendingApprovals' => Attendance::query()->where('approval_status', 'draft')->count()
                + Timesheet::query()->where('status', 'submitted')->count()
                + LeaveRequest::query()->where('status', 'pending')->count(),
            'crews' => Crew::query()->where('status', 'active')->count(),
        ]);
    }

    /** Certifications + documents expiring within N days. */
    public function expiryAlerts(Request $request): JsonResponse
    {
        $this->guardManage($request);
        $days = (int) ($request->validate(['days' => 'nullable|integer|min:1|max:365'])['days'] ?? 60);
        $until = now()->addDays($days)->toDateString();
        $certs = EmployeeSkill::query()->with('employee:id,code,name')
            ->where('status', 'active')->whereNotNull('expires_on')->where('expires_on', '<=', $until)
            ->orderBy('expires_on')->get()
            ->map(fn ($s) => ['kind' => 'certification', 'employeeId' => $s->employee_id,
                'code' => $s->employee?->code, 'name' => $s->employee?->name, 'label' => $s->skill,
                'expiryDate' => $s->expires_on->toDateString(),
                'daysLeft' => (int) now()->startOfDay()->diffInDays($s->expires_on, false)]);

        return response()->json(['days' => $days, 'data' => $certs->values()]);
    }

    /* ------------------------------------------------------------ attendance */

    /**
     * Supervisor bulk attendance for a crew / employee list on one day.
     * Body: {date, crewId?|employeeIds[], entries?: {employeeId: {status,checkIn,checkOut,projectId}}, status?, checkIn?, checkOut?}
     */
    public function bulkAttendance(Request $request): JsonResponse
    {
        $this->guardManage($request);
        $data = $request->validate([
            'date' => 'required|date',
            'crewId' => 'nullable|integer',
            'employeeIds' => 'nullable|array|max:500',
            'employeeIds.*' => 'integer',
            'entries' => 'nullable|array',
            'status' => 'nullable|in:present,late,absent,leave,half_day',
            'checkIn' => 'nullable|date_format:H:i',
            'checkOut' => 'nullable|date_format:H:i',
            'projectId' => 'nullable|integer',
        ]);
        $ids = collect($data['employeeIds'] ?? []);
        if (! empty($data['crewId'])) {
            $crew = Crew::findOrFail($data['crewId']);
            $ids = $ids->merge($crew->members()->pluck('employee_id'));
            if ($crew->leader_employee_id) {
                $ids->push($crew->leader_employee_id);
            }
        }
        $ids = $ids->unique()->values();
        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['employeeIds' => tr('اختر فريقًا أو موظفين', 'Choose a crew or employees')]);
        }
        // Supervisors may only record for their people; HR for anyone.
        if (! $this->isHr($request)) {
            $allowed = $this->supervisedIds($request);
            $me = Employee::query()->where('user_id', $request->user()->id)->first();
            if ($me) {
                $allowed[] = $me->id;
            }
            abort_unless($ids->diff($allowed)->isEmpty(), 403,
                tr('يمكنك تسجيل الحضور لمرؤوسيك فقط', 'You can only record attendance for your reports'));
        }

        $saved = [];
        foreach ($ids as $employeeId) {
            $entry = (array) (($data['entries'] ?? [])[$employeeId] ?? ($data['entries'] ?? [])[(string) $employeeId] ?? []);
            $row = Attendance::query()->where('employee_id', $employeeId)
                ->whereDate('date', $data['date'])->first()
                ?? new Attendance(['employee_id' => $employeeId, 'date' => $data['date']]);
            if ($row->exists && $row->approval_status === 'locked') {
                continue; // payroll-locked rows are immutable
            }
            $assignment = Employee::find($employeeId)?->currentAssignment($data['date']);
            $row->forceFill([
                'tenant_id' => $row->tenant_id ?? app(TenantContext::class)->id(),
                'status' => $entry['status'] ?? $data['status'] ?? 'present',
                'check_in' => $entry['checkIn'] ?? $data['checkIn'] ?? $row->check_in,
                'check_out' => $entry['checkOut'] ?? $data['checkOut'] ?? $row->check_out,
                'project_id' => $entry['projectId'] ?? $data['projectId'] ?? $assignment?->project_id ?? $row->project_id,
                'shift_id' => $entry['shiftId'] ?? $assignment?->shift_id ?? $row->shift_id,
                'source' => 'supervisor',
            ])->save();
            $saved[] = $this->attendancePayload($row->fresh());
        }

        return response()->json(['date' => $data['date'], 'saved' => count($saved), 'data' => $saved]);
    }

    private function attendancePayload(Attendance $a): array
    {
        return ['id' => $a->id, 'employeeId' => $a->employee_id,
            'employeeName' => $a->employee?->name, 'date' => $a->date?->toDateString(),
            'status' => $a->status, 'source' => $a->source, 'approvalStatus' => $a->approval_status,
            'checkIn' => $a->check_in ? substr((string) $a->check_in, 0, 5) : null,
            'checkOut' => $a->check_out ? substr((string) $a->check_out, 0, 5) : null,
            'lateMinutes' => (int) $a->late_minutes, 'earlyLeaveMinutes' => (int) $a->early_leave_minutes,
            'workedMinutes' => (int) $a->worked_minutes, 'overtimeMinutes' => (int) $a->overtime_minutes,
            'projectId' => $a->project_id, 'shiftId' => $a->shift_id];
    }

    public function approveAttendance(Request $request, int $id): JsonResponse
    {
        $row = Attendance::findOrFail($id);
        $this->guardApprove($request, $row->employee_id);
        abort_if($row->approval_status === 'locked', 422, tr('السجل مقفل بالفعل', 'Record is already locked'));
        $row->forceFill(['approval_status' => 'approved', 'approved_by' => $request->user()->id,
            'approved_at' => now()])->save();

        return response()->json($this->attendancePayload($row->fresh()));
    }

    public function lockAttendance(Request $request, int $id): JsonResponse
    {
        $row = Attendance::findOrFail($id);
        $this->guardApprove($request, $row->employee_id);
        abort_unless($row->approval_status === 'approved', 422,
            tr('اعتمد السجل أولًا قبل القفل', 'Approve the record before locking it'));
        $row->forceFill(['approval_status' => 'locked'])->save();

        return response()->json($this->attendancePayload($row->fresh()));
    }

    public function approveTimesheet(Request $request, int $id): JsonResponse
    {
        $row = Timesheet::findOrFail($id);
        $this->guardApprove($request, $row->employee_id);
        abort_if($row->status === 'locked', 422, tr('السجل مقفل بالفعل', 'Record is already locked'));
        $row->forceFill(['status' => 'approved', 'approved_by' => $request->user()->id,
            'approved_at' => now()])->save();

        return response()->json(['id' => $row->id, 'status' => $row->status]);
    }

    public function lockTimesheet(Request $request, int $id): JsonResponse
    {
        $row = Timesheet::findOrFail($id);
        $this->guardApprove($request, $row->employee_id);
        abort_unless($row->status === 'approved', 422,
            tr('اعتمد السجل أولًا قبل القفل', 'Approve the record before locking it'));
        $row->forceFill(['status' => 'locked'])->save();

        return response()->json(['id' => $row->id, 'status' => $row->status]);
    }

    public function decideLeave(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected']);
        $row = LeaveRequest::findOrFail($id);
        $this->guardApprove($request, $row->employee_id);
        abort_unless($row->status === 'pending', 422, tr('تم البت في الطلب بالفعل', 'Request already decided'));
        $row->forceFill(['status' => $data['decision'], 'approved_by' => $request->user()->id])->save();

        return response()->json(['id' => $row->id, 'status' => $row->status]);
    }

    /* ------------------------------------------------------------ supervisor view */

    /** My crew today: direct reports + led crews with attendance/tasks/assignments. */
    public function myCrew(Request $request): JsonResponse
    {
        $this->guardPlan();
        $today = now()->toDateString();
        if ($this->isHr($request)) {
            $ids = Employee::query()->where('status', 'active')->pluck('id')->all();
        } else {
            $ids = $this->supervisedIds($request);
        }
        $employees = Employee::query()->with('supervisor:id,name')->whereIn('id', $ids)->orderBy('code')->get();
        $attendance = Attendance::query()->whereIn('employee_id', $ids)->whereDate('date', $today)
            ->get()->keyBy('employee_id');
        $tasks = Task::query()->whereNotIn('status', ['done', 'cancelled'])
            ->where(fn ($q) => $q->whereIn('employee_id', $ids)
                ->orWhereIn('crew_id', Crew::query()->where('leader_employee_id',
                    Employee::query()->where('user_id', $request->user()->id)->value('id'))->pluck('id')))
            ->orderBy('due_date')->get();

        return response()->json([
            'date' => $today,
            'data' => $employees->map(fn ($e) => array_merge($this->employeePayload($e), [
                'attendanceToday' => isset($attendance[$e->id]) ? $this->attendancePayload($attendance[$e->id]) : null,
                'openTasks' => $tasks->where('employee_id', $e->id)->count(),
            ]))->values(),
            'tasks' => $tasks->map(fn ($t) => $this->taskPayload($t))->values(),
            'pendingApprovals' => [
                'attendance' => Attendance::query()->whereIn('employee_id', $ids)
                    ->where('approval_status', 'draft')->count(),
                'timesheets' => Timesheet::query()->whereIn('employee_id', $ids)
                    ->where('status', 'submitted')->count(),
                'leaves' => LeaveRequest::query()->whereIn('employee_id', $ids)
                    ->where('status', 'pending')->count(),
            ],
        ]);
    }

    private function taskPayload(Task $t): array
    {
        return ['id' => $t->id, 'title' => $t->title, 'description' => $t->description,
            'projectId' => $t->project_id, 'employeeId' => $t->employee_id, 'crewId' => $t->crew_id,
            'assigneeId' => $t->assignee_id, 'priority' => $t->priority, 'status' => $t->status,
            'dueDate' => $t->due_date?->toDateString(), 'completionNotes' => $t->completion_notes,
            'completedAt' => $t->completed_at?->toIso8601String(), 'photo' => $t->photo];
    }

    public function completeTask(Request $request, int $id): JsonResponse
    {
        $this->guardPlan();
        $data = $request->validate([
            'completionNotes' => 'nullable|string|max:5000',
            'photo' => 'nullable|string|max:500',
        ]);
        $task = Task::findOrFail($id);
        $me = Employee::query()->where('user_id', $request->user()->id)->first();
        $mine = $me && ((int) $task->employee_id === (int) $me->id
            || ($task->crew_id && CrewMember::query()->where('crew_id', $task->crew_id)
                ->where('employee_id', $me->id)->exists()));
        abort_unless($mine || $this->isHr($request)
            || ($task->employee_id && in_array($task->employee_id, $this->supervisedIds($request), true))
            || (int) $task->assignee_id === (int) $request->user()->id, 403);
        $task->forceFill(['status' => 'done',
            'completion_notes' => $data['completionNotes'] ?? $task->completion_notes,
            'photo' => $data['photo'] ?? $task->photo])->save();

        return response()->json($this->taskPayload($task->fresh()));
    }

    /* ------------------------------------------------------------ custody */

    public function overdueCustody(Request $request): JsonResponse
    {
        $this->guardManage($request);
        $rows = CustodyRecord::query()->with('employee:id,code,name')
            ->where('status', 'issued')->whereNotNull('due_on')
            ->where('due_on', '<', now()->toDateString())->orderBy('due_on')->get();

        return response()->json(['count' => $rows->count(), 'data' => $rows->map(fn ($c) => [
            'id' => $c->id, 'employeeId' => $c->employee_id, 'employeeName' => $c->employee?->name,
            'itemName' => $c->item_name, 'itemType' => $c->item_type, 'quantity' => (int) $c->quantity,
            'issuedOn' => $c->issued_on?->toDateString(), 'dueOn' => $c->due_on?->toDateString(),
            'daysOverdue' => (int) $c->due_on->diffInDays(now()->startOfDay()),
        ])->values()]);
    }

    public function returnCustody(Request $request, int $id): JsonResponse
    {
        $this->guardManage($request);
        $data = $request->validate([
            'returnedOn' => 'nullable|date', 'conditionIn' => 'nullable|string|max:30',
            'signatureNote' => 'nullable|string|max:500',
        ]);
        $row = CustodyRecord::findOrFail($id);
        abort_if($row->status === 'returned', 422, tr('العهدة مُرجعة بالفعل', 'Custody already returned'));
        $row->forceFill(['returned_on' => $data['returnedOn'] ?? now()->toDateString(),
            'condition_in' => $data['conditionIn'] ?? $row->condition_in,
            'signature_note' => $data['signatureNote'] ?? $row->signature_note,
            'status' => 'returned'])->save();

        return response()->json(['id' => $row->id, 'status' => $row->status,
            'returnedOn' => $row->returned_on?->toDateString()]);
    }

    /* ------------------------------------------------------------ payroll feed */

    public function payrollFeed(Request $request): JsonResponse
    {
        $this->guardPlan();
        abort_unless($request->user()->canAccess('payroll') || $this->isHr($request), 403);
        $data = $request->validate([
            'month' => 'nullable|date_format:Y-m', 'employeeId' => 'nullable|integer',
        ]);
        $month = $data['month'] ?? now()->format('Y-m');

        return response()->json(['month' => $month,
            'data' => WorkforcePayroll::feed($month, $data['employeeId'] ?? null)]);
    }

    public function applyPayrollFeed(Request $request): JsonResponse
    {
        $this->guardPlan();
        abort_unless($request->user()->canAccess('payroll'), 403);
        $data = $request->validate(['runId' => 'required|integer']);
        $run = PayrollRun::findOrFail($data['runId']);
        abort_if($run->status === 'paid', 422, tr('المسير مصروف ولا يمكن تعديله', 'Run is paid and cannot be changed'));
        $lines = WorkforcePayroll::applyToRun($run);

        return response()->json(['runId' => $run->id, 'month' => $run->month,
            'applied' => count($lines), 'data' => $lines]);
    }

    /* ------------------------------------------------------------ self-service */

    public function me(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);
        $today = now()->toDateString();

        return response()->json([
            'employee' => array_merge($this->employeePayload($e), [
                'hireDate' => $e->hire_date?->toDateString(),
                'leaveBalance' => $e->leaveBalance(now()->year),
                'leaveEntitlement' => (int) ($e->annual_leave_entitlement ?? 21),
            ]),
            'attendanceToday' => ($a = Attendance::query()->where('employee_id', $e->id)
                ->whereDate('date', $today)->first()) ? $this->attendancePayload($a) : null,
            'openTasks' => $this->myTasksQuery($e)->count(),
            'custodyItems' => $e->custodyRecords()->where('status', 'issued')->count(),
            'expiringDocuments' => collect([
                'iqama' => $e->iqama_expiry, 'passport' => $e->passport_expiry, 'contract' => $e->contract_end_date,
            ])->filter(fn ($d) => $d && $d->lte(now()->addDays(60)))->count()
                + $e->skills()->where('status', 'active')->whereNotNull('expires_on')
                    ->where('expires_on', '<=', now()->addDays(60)->toDateString())->count(),
        ]);
    }

    private function myTasksQuery(Employee $e)
    {
        $crewIds = CrewMember::query()->where('employee_id', $e->id)->pluck('crew_id');

        return Task::query()->where(fn ($q) => $q->where('employee_id', $e->id)
            ->orWhereIn('crew_id', $crewIds))->orderBy('due_date');
    }

    public function myTasks(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);

        return response()->json(['data' => $this->myTasksQuery($e)->get()
            ->map(fn ($t) => $this->taskPayload($t))->values()]);
    }

    public function myAttendance(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);
        $month = $request->validate(['month' => 'nullable|date_format:Y-m'])['month'] ?? now()->format('Y-m');
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $rows = Attendance::query()->where('employee_id', $e->id)
            ->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')->get();

        return response()->json(['month' => $month,
            'data' => $rows->map(fn ($a) => $this->attendancePayload($a))->values(),
            'summary' => ['present' => $rows->whereIn('status', ['present', 'late'])->count(),
                'late' => $rows->where('status', 'late')->count(),
                'absent' => $rows->where('status', 'absent')->count(),
                'workedMinutes' => (int) $rows->sum('worked_minutes'),
                'overtimeMinutes' => (int) $rows->sum('overtime_minutes')]]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        return $this->selfPunch($request, true);
    }

    public function checkOut(Request $request): JsonResponse
    {
        return $this->selfPunch($request, false);
    }

    private function selfPunch(Request $request, bool $in): JsonResponse
    {
        $e = $this->myEmployee($request);
        $data = $request->validate(['time' => 'nullable|date_format:H:i', 'projectId' => 'nullable|integer']);
        $today = now()->toDateString();
        $row = Attendance::query()->where('employee_id', $e->id)->whereDate('date', $today)->first()
            ?? new Attendance(['employee_id' => $e->id, 'date' => $today]);
        abort_if($row->exists && $row->approval_status === 'locked', 422,
            tr('حضور اليوم مقفل للرواتب', "Today's attendance is locked for payroll"));
        $assignment = $e->currentAssignment($today);
        $time = $data['time'] ?? now()->format('H:i');
        $row->forceFill([
            'tenant_id' => $row->tenant_id ?? app(TenantContext::class)->id(),
            'source' => 'self',
            'project_id' => $data['projectId'] ?? $assignment?->project_id ?? $row->project_id,
            'shift_id' => $assignment?->shift_id ?? $e->shift_id ?? $row->shift_id,
            $in ? 'check_in' : 'check_out' => $time,
            'status' => $row->status ?: 'present',
        ])->save();

        return response()->json($this->attendancePayload($row->fresh()));
    }

    public function myTimesheets(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);

        return response()->json(['data' => Timesheet::query()->where('employee_id', $e->id)
            ->orderByDesc('week_start')->get()->map(fn ($t) => [
                'id' => $t->id, 'weekStart' => $t->week_start?->toDateString(),
                'projectId' => $t->project_id, 'hours' => (float) $t->hours,
                'overtime' => (float) $t->overtime, 'status' => $t->status,
            ])->values()]);
    }

    public function myPayslips(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);

        return response()->json(['data' => PayrollItem::query()->with('run')
            ->where('employee_id', $e->id)->orderByDesc('id')->get()->map(fn ($i) => [
                'id' => $i->id, 'month' => $i->run?->month, 'runStatus' => $i->run?->status,
                'basic' => (float) $i->basic, 'allowances' => (float) $i->allowances,
                'overtime' => (float) $i->overtime, 'deductions' => (float) $i->deductions,
                'net' => (float) $i->net,
            ])->values()]);
    }

    public function myLeaves(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);

        return response()->json([
            'balance' => $e->leaveBalance(now()->year),
            'entitlement' => (int) ($e->annual_leave_entitlement ?? 21),
            'taken' => $e->leaveTaken(now()->year),
            'data' => $e->leaves()->orderByDesc('from_date')->get()->map(fn ($l) => [
                'id' => $l->id, 'type' => $l->type, 'from' => $l->from_date?->toDateString(),
                'to' => $l->to_date?->toDateString(), 'days' => (int) $l->days,
                'reason' => $l->reason, 'status' => $l->status,
            ])->values(),
        ]);
    }

    public function storeMyLeave(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);
        $data = $request->validate([
            'type' => 'required|in:annual,sick,emergency,unpaid,other',
            'from' => 'required|date', 'to' => 'required|date|after_or_equal:from',
            'reason' => 'nullable|string|max:1000',
        ]);
        $days = Carbon::parse($data['from'])->diffInDays(Carbon::parse($data['to'])) + 1;
        $leave = LeaveRequest::create([
            'tenant_id' => app(TenantContext::class)->id(), 'employee_id' => $e->id,
            'type' => $data['type'], 'from_date' => $data['from'], 'to_date' => $data['to'],
            'days' => $days, 'reason' => $data['reason'] ?? null, 'status' => 'pending',
        ]);

        return response()->json(['id' => $leave->id, 'status' => $leave->status, 'days' => $days], 201);
    }

    public function myCustody(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);

        return response()->json(['data' => $e->custodyRecords()->orderBy('due_on')->get()
            ->map(fn ($c) => ['id' => $c->id, 'itemName' => $c->item_name, 'itemType' => $c->item_type,
                'quantity' => (int) $c->quantity, 'issuedOn' => $c->issued_on?->toDateString(),
                'dueOn' => $c->due_on?->toDateString(), 'returnedOn' => $c->returned_on?->toDateString(),
                'status' => $c->status, 'displayStatus' => $c->displayStatus(), 'overdue' => $c->isOverdue(),
            ])->values()]);
    }

    public function myDocuments(Request $request): JsonResponse
    {
        $e = $this->myEmployee($request);
        $docs = collect([
            ['kind' => 'iqama', 'label' => tr('الإقامة', 'Iqama'), 'expiryDate' => $e->iqama_expiry?->toDateString()],
            ['kind' => 'passport', 'label' => tr('جواز السفر', 'Passport'), 'expiryDate' => $e->passport_expiry?->toDateString()],
            ['kind' => 'contract', 'label' => tr('نهاية العقد', 'Contract end'), 'expiryDate' => $e->contract_end_date?->toDateString()],
        ])->filter(fn ($d) => $d['expiryDate'])->values();

        return response()->json([
            'documents' => $docs,
            'skills' => $e->skills()->orderBy('expires_on')->get()->map(fn ($s) => [
                'id' => $s->id, 'skill' => $s->skill, 'level' => $s->level,
                'certNumber' => $s->cert_number, 'issuedOn' => $s->issued_on?->toDateString(),
                'expiresOn' => $s->expires_on?->toDateString(), 'status' => $s->status,
                'expiringSoon' => $s->isExpiringWithin(60),
            ])->values(),
        ]);
    }
}
