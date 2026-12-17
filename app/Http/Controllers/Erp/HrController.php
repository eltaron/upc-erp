<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** HR polish: payslips, attendance summary, leave balances, expiry alerts. */
class HrController extends Controller
{
    private function guard(Request $request, string $module = 'employees'): void
    {
        abort_unless($request->user()->canAccess($module)
            || $request->user()->canAccess('payroll')
            || $request->user()->canAccess('attendance')
            || $request->user()->canAccess('leaves'), 403);
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('employees') && ! $tenant->entitledTo('payroll')) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
    }

    /** Payslip payload for one payroll item (printable page consumes this). */
    public function payslip(Request $request, int $itemId): JsonResponse
    {
        $this->guard($request, 'payroll');
        $item = PayrollItem::with(['employee', 'run'])->findOrFail($itemId);
        $e = $item->employee;

        return response()->json([
            'itemId' => $item->id,
            'month' => $item->run?->month,
            'runStatus' => $item->run?->status,
            'employee' => [
                'id' => $e?->id, 'code' => $e?->code, 'name' => $e?->name, 'nameEn' => $e?->name_en,
                'department' => $e?->department, 'position' => $e?->position,
            ],
            'earnings' => [
                'basic' => (float) $item->basic,
                'allowances' => (float) $item->allowances,
                'overtime' => (float) $item->overtime,
                'gross' => round((float) $item->basic + (float) $item->allowances + (float) $item->overtime, 2),
            ],
            'deductions' => (float) $item->deductions,
            'net' => (float) $item->net,
            'currency' => app(TenantContext::class)->get()?->currency ?: config('upc.currency', 'SAR'),
            'company' => app(TenantContext::class)->get()?->branding()['name'] ?? config('app.name'),
        ]);
    }

    /** Payslip lookup by payroll run + employee (HR insights picker). */
    public function payslipByRun(Request $request, int $runId, int $employeeId): JsonResponse
    {
        $item = PayrollItem::where('payroll_run_id', $runId)->where('employee_id', $employeeId)->firstOrFail();

        return $this->payslip($request, $item->id);
    }

    /** Per-employee attendance counts for a month (YYYY-MM). */
    public function attendanceSummary(Request $request): JsonResponse
    {
        $this->guard($request, 'attendance');
        $data = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'employeeId' => 'nullable|integer',
        ]);
        $month = $data['month'] ?? now()->format('Y-m');
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $employees = Employee::query()->where('status', 'active')
            ->when(! empty($data['employeeId']), fn ($q) => $q->whereKey($data['employeeId']))
            ->orderBy('code')->get();
        $rows = Attendance::query()->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()->groupBy('employee_id');

        return response()->json([
            'month' => $month,
            'data' => $employees->map(function ($e) use ($rows) {
                $mine = $rows->get($e->id, collect());
                $count = fn ($s) => $mine->where('status', $s)->count();

                return [
                    'employeeId' => $e->id, 'code' => $e->code, 'name' => $e->name,
                    'department' => $e->department,
                    'present' => $count('present'), 'late' => $count('late'),
                    'absent' => $count('absent'), 'leave' => $count('leave'),
                    'recorded' => $mine->count(),
                ];
            })->values(),
        ]);
    }

    /** Annual leave entitlement − approved taken = balance, per employee. */
    public function leaveBalances(Request $request): JsonResponse
    {
        $this->guard($request, 'leaves');
        $year = (int) ($request->validate(['year' => 'nullable|integer|min:2000|max:2100'])['year'] ?? now()->year);

        return response()->json([
            'year' => $year,
            'data' => Employee::query()->where('status', 'active')->orderBy('code')->get()->map(fn ($e) => [
                'employeeId' => $e->id, 'code' => $e->code, 'name' => $e->name,
                'department' => $e->department,
                'entitlement' => (int) ($e->annual_leave_entitlement ?? 21),
                'taken' => $e->leaveTaken($year),
                'pending' => (int) $e->leaves()->where('type', 'annual')->where('status', 'pending')
                    ->whereYear('from_date', $year)->sum('days'),
                'balance' => $e->leaveBalance($year),
            ])->values(),
        ]);
    }

    /** Iqama / passport / contract expiries within N days (default 60). */
    public function expiryAlerts(Request $request): JsonResponse
    {
        $this->guard($request, 'employees');
        $days = (int) ($request->validate(['days' => 'nullable|integer|min:1|max:365'])['days'] ?? 60);
        $today = now()->startOfDay();
        $until = $today->copy()->addDays($days);

        $fields = [
            'iqama' => ['iqama_expiry', tr('الإقامة', 'Iqama')],
            'passport' => ['passport_expiry', tr('جواز السفر', 'Passport')],
            'contract' => ['contract_end_date', tr('نهاية العقد', 'Contract end')],
        ];
        $alerts = collect();
        foreach (Employee::query()->where('status', 'active')->get() as $e) {
            foreach ($fields as $type => [$col, $label]) {
                $date = $e->{$col};
                if ($date && $date->lte($until)) {
                    $alerts->push([
                        'employeeId' => $e->id, 'code' => $e->code, 'name' => $e->name,
                        'department' => $e->department, 'type' => $type, 'label' => $label,
                        'expiryDate' => $date->toDateString(),
                        'daysLeft' => (int) $today->diffInDays($date, false),
                        'expired' => $date->lt($today),
                    ]);
                }
            }
        }

        return response()->json([
            'days' => $days,
            'count' => $alerts->count(),
            'data' => $alerts->sortBy('daysLeft')->values(),
        ]);
    }
}
