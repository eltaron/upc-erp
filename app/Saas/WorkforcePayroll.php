<?php

namespace App\Saas;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Timesheet;
use Illuminate\Support\Carbon;

/**
 * Payroll feed for daily/hourly workforce staff.
 *
 * Only APPROVED or LOCKED attendance counts. Daily-rate staff earn the day
 * rate per present/late day (half for half_day) plus overtime at
 * daily_rate/8 × shift multiplier. Hourly staff earn worked minutes at the
 * hourly rate with overtime minutes at rate × multiplier. Approved/locked
 * timesheets are used only when the employee has no approved attendance in
 * the month (avoids double counting). Salaried (full_time) staff are never
 * touched — their existing payroll flow is unchanged.
 */
class WorkforcePayroll
{
    public static function eligible(Employee $e): bool
    {
        return in_array($e->employment_type, ['daily', 'contract'], true)
            || ((float) $e->hourly_rate > 0 && (float) $e->salary <= 0);
    }

    /** @return array{employeeId:int,code:?string,name:string,employmentType:string,workforceType:string,days:float,workedMinutes:int,overtimeMinutes:int,basic:float,overtime:float,gross:float,source:string} */
    public static function compute(Employee $e, string $month): array
    {
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $rows = Attendance::query()->where('employee_id', $e->id)
            ->whereIn('approval_status', ['approved', 'locked'])
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->with('shift')->get();

        $days = 0.0;
        $worked = 0;
        $overtimeMin = 0;
        $overtimePay = 0.0;
        $basic = 0.0;
        $source = 'attendance';

        if ($rows->isNotEmpty()) {
            foreach ($rows as $r) {
                $mult = (float) ($r->shift?->overtime_multiplier ?? 1.5);
                $worked += (int) $r->worked_minutes;
                $overtimeMin += (int) $r->overtime_minutes;
                if ((float) $e->daily_rate > 0 && $e->employment_type !== 'contract') {
                    $dayFactor = match ($r->status) {
                        'present', 'late' => 1.0,
                        'half_day' => 0.5,
                        default => 0.0,
                    };
                    $days += $dayFactor;
                    $basic += $dayFactor * (float) $e->daily_rate;
                    $overtimePay += ($r->overtime_minutes / 60) * ((float) $e->daily_rate / 8) * $mult;
                } else {
                    $rate = (float) $e->hourly_rate;
                    $regularMin = max(0, (int) $r->worked_minutes - (int) $r->overtime_minutes);
                    $basic += ($regularMin / 60) * $rate;
                    $overtimePay += ($r->overtime_minutes / 60) * $rate * $mult;
                    $days += in_array($r->status, ['present', 'late'], true) ? 1 : ($r->status === 'half_day' ? 0.5 : 0);
                }
            }
        } else {
            $source = 'timesheets';
            $sheets = Timesheet::query()->where('employee_id', $e->id)
                ->whereIn('status', ['approved', 'locked'])
                ->whereBetween('week_start', [$start->toDateString(), $end->toDateString()])
                ->get();
            $hours = (float) $sheets->sum('hours');
            $otHours = (float) $sheets->sum('overtime');
            $worked = (int) round($hours * 60);
            $overtimeMin = (int) round($otHours * 60);
            if ((float) $e->daily_rate > 0 && $e->employment_type !== 'contract') {
                $days = $hours > 0 ? round($hours / 8, 2) : 0;
                $basic = $days * (float) $e->daily_rate;
                $overtimePay = $otHours * ((float) $e->daily_rate / 8) * 1.5;
            } else {
                $basic = max(0, $hours - $otHours) * (float) $e->hourly_rate;
                $overtimePay = $otHours * (float) $e->hourly_rate * 1.5;
                $days = $hours > 0 ? round($hours / 8, 2) : 0;
            }
        }

        $basic = round($basic, 2);
        $overtimePay = round($overtimePay, 2);

        return [
            'employeeId' => $e->id, 'code' => $e->code, 'name' => $e->name,
            'employmentType' => $e->employment_type, 'workforceType' => $e->workforce_type,
            'days' => $days, 'workedMinutes' => $worked, 'overtimeMinutes' => $overtimeMin,
            'basic' => $basic, 'overtime' => $overtimePay,
            'gross' => round($basic + $overtimePay, 2), 'source' => $source,
        ];
    }

    /** Feed lines for every eligible active employee in the month. */
    public static function feed(string $month, ?int $employeeId = null): array
    {
        return Employee::query()->where('status', 'active')
            ->when($employeeId, fn ($q) => $q->whereKey($employeeId))
            ->orderBy('code')->get()
            ->filter(fn ($e) => self::eligible($e))
            ->map(fn ($e) => self::compute($e, $month))
            ->values()->all();
    }

    /**
     * Write feed lines into a payroll run as PayrollItem rows (upsert per
     * employee) and refresh run totals. Salaried items already in the run
     * are preserved; only eligible workforce lines are replaced.
     */
    public static function applyToRun(PayrollRun $run): array
    {
        $lines = self::feed($run->month);
        foreach ($lines as $line) {
            PayrollItem::updateOrCreate(
                ['payroll_run_id' => $run->id, 'employee_id' => $line['employeeId']],
                ['tenant_id' => $run->tenant_id, 'basic' => $line['basic'], 'allowances' => 0,
                    'overtime' => $line['overtime'], 'deductions' => 0, 'net' => $line['gross']]
            );
        }
        $items = $run->items()->get();
        $run->forceFill([
            'employees_count' => $items->count(),
            'gross' => round($items->sum(fn ($i) => (float) $i->basic + (float) $i->allowances + (float) $i->overtime), 2),
            'deductions' => round($items->sum(fn ($i) => (float) $i->deductions), 2),
            'net' => round($items->sum(fn ($i) => (float) $i->net), 2),
        ])->save();

        return $lines;
    }
}
