<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Crew;
use App\Models\CrewMember;
use App\Models\CustodyRecord;
use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\EmployeeSkill;
use App\Models\Project;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sprint 8 demo workforce for tenant #1 (idempotent, additive):
 * classifies the existing employees (engineers/supervisors/technicians/
 * driver/admin), adds daily-rate workers, day/night shifts, a site crew
 * with assignments, a week of attendance (approved + today draft),
 * workforce tasks, tool/PPE custody (one overdue), skills/certs (one
 * expiring soon), self-service login links, and workforce role grants.
 * Existing seed data is classified/linked, never removed.
 */
class WorkforceSeeder extends Seeder
{
    public function run(): void
    {
        // Role grants (all tenants): workforce for manager/hr/engineer/worker.
        Role::withoutTenantScope()->whereIn('slug', ['manager', 'hr', 'engineer', 'worker'])
            ->get()->each(function (Role $role) {
                $modules = $role->modules ?? [];
                if (! in_array('workforce', $modules, true) && ! in_array('*', $modules, true)) {
                    $modules[] = 'workforce';
                    $role->forceFill(['modules' => $modules])->save();
                }
            });

        $tenant = Tenant::where('slug', config('saas.default_tenant', 'upc'))->first();
        if (! $tenant) {
            return;
        }
        $tid = $tenant->id;
        $emp = fn (string $code) => Employee::withoutTenantScope()
            ->where('tenant_id', $tid)->where('code', $code)->first();

        $day = Shift::withoutTenantScope()->firstOrCreate(
            ['tenant_id' => $tid, 'code' => 'DAY'],
            ['name' => 'وردية نهارية', 'starts_at' => '07:00', 'ends_at' => '15:00',
                'grace_minutes' => 10, 'overtime_after_minutes' => 480, 'overtime_multiplier' => 1.5]
        );
        Shift::withoutTenantScope()->firstOrCreate(
            ['tenant_id' => $tid, 'code' => 'NIGHT'],
            ['name' => 'وردية ليلية', 'starts_at' => '19:00', 'ends_at' => '03:00',
                'grace_minutes' => 10, 'overtime_after_minutes' => 480, 'overtime_multiplier' => 1.5, 'is_night' => true]
        );

        // Classify existing employees (only while still unclassified).
        $map = [
            'EMP-001' => ['admin', 'management'], 'EMP-002' => ['supervisor', 'projects'],
            'EMP-003' => ['engineer', 'MEP'], 'EMP-004' => ['engineer', 'electrical'],
            'EMP-005' => ['admin', 'sales'], 'EMP-006' => ['admin', 'finance'],
            'EMP-007' => ['admin', 'hr'], 'EMP-008' => ['admin', 'marketing'],
            'EMP-009' => ['technician', 'HVAC'], 'EMP-010' => ['technician', 'electrical'],
            'EMP-011' => ['technician', 'plumbing'], 'EMP-012' => ['supervisor', 'HSE'],
            'EMP-013' => ['supervisor', 'equipment'], 'EMP-014' => ['driver', 'heavy equipment'],
        ];
        foreach ($map as $code => [$type, $trade]) {
            $e = $emp($code);
            if ($e && $e->workforce_type === 'other') {
                $e->forceFill(['workforce_type' => $type, 'trade' => $trade, 'shift_id' => $day->id])->save();
            }
        }
        $supervisor = $emp('EMP-012');
        $pm = $emp('EMP-002');
        foreach (['EMP-003', 'EMP-004'] as $code) {
            $e = $emp($code);
            if ($e && ! $e->supervisor_id && $pm) {
                $e->forceFill(['supervisor_id' => $pm->id])->save();
            }
        }
        foreach (['EMP-009', 'EMP-010', 'EMP-011'] as $code) {
            $e = $emp($code);
            if ($e && ! $e->supervisor_id && $supervisor) {
                $e->forceFill(['supervisor_id' => $supervisor->id])->save();
            }
        }

        // Self-service login links (staff account <-> employee record).
        $links = ['site@ultra-progress.com' => 'EMP-003', 'hr@ultra-progress.com' => 'EMP-007'];
        foreach ($links as $email => $code) {
            $user = User::where('email', $email)->first();
            $e = $emp($code);
            if ($user && $e && ! $e->user_id) {
                $e->forceFill(['user_id' => $user->id])->save();
            }
        }

        // Daily-rate demo workers.
        $workers = collect();
        foreach ([['WF-W01', 'عامل موقع أول', 'general', 180], ['WF-W02', 'عامل موقع', 'general', 150],
            ['WF-W03', 'مساعد فني', 'HVAC helper', 160], ['WF-W04', 'عامل يومية', 'general', 140]] as [$code, $name, $trade, $rate]) {
            $workers->push(Employee::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'code' => $code],
                ['name' => $name, 'department' => 'site', 'position' => $name,
                    'workforce_type' => 'worker', 'trade' => $trade, 'employment_type' => 'daily',
                    'daily_rate' => $rate, 'salary' => 0, 'status' => 'active',
                    'supervisor_id' => $supervisor?->id, 'shift_id' => $day->id,
                    'hire_date' => now()->subMonths(3)->toDateString()]
            ));
        }
        $workerUser = User::where('email', 'worker@ultra-progress.com')->first();
        if ($workerUser && $workers->first() && ! $workers->first()->user_id) {
            $workers->first()->forceFill(['user_id' => $workerUser->id])->save();
        }

        $project = Project::withoutTenantScope()->where('tenant_id', $tid)->orderBy('id')->first();

        $crew = Crew::withoutTenantScope()->firstOrCreate(
            ['tenant_id' => $tid, 'code' => 'CRW-01'],
            ['name' => 'فريق الموقع الأول', 'leader_employee_id' => $supervisor?->id,
                'project_id' => $project?->id, 'trade' => 'MEP', 'status' => 'active']
        );
        $members = collect(['EMP-009', 'EMP-010', 'EMP-011'])->map($emp)->filter()->merge($workers);
        foreach ($members as $member) {
            CrewMember::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'crew_id' => $crew->id, 'employee_id' => $member->id],
                ['role' => $member->trade]
            );
            if ($project) {
                $exists = EmployeeAssignment::withoutTenantScope()
                    ->where('tenant_id', $tid)->where('employee_id', $member->id)
                    ->where('status', 'active')->exists();
                if (! $exists) {
                    EmployeeAssignment::withoutTenantScope()->create([
                        'tenant_id' => $tid, 'employee_id' => $member->id,
                        'project_id' => $project->id, 'crew_id' => $crew->id, 'shift_id' => $day->id,
                        'role_on_site' => $member->trade,
                        'starts_on' => now()->subDays(30)->toDateString(), 'status' => 'active',
                    ]);
                }
            }
        }

        // A week of attendance: past days approved, today draft.
        foreach ($members as $i => $member) {
            for ($d = 6; $d >= 0; $d--) {
                $date = now()->subDays($d)->toDateString();
                $exists = Attendance::withoutTenantScope()
                    ->where('employee_id', $member->id)->whereDate('date', $date)->exists();
                if (! $exists) {
                    Attendance::withoutTenantScope()->create([
                        'tenant_id' => $tid, 'employee_id' => $member->id, 'date' => $date,
                        'status' => ($d === 2 && $i === 0) ? 'late' : 'present',
                        'check_in' => ($d === 2 && $i === 0) ? '07:40' : '07:05',
                        'check_out' => '15:30', 'project_id' => $project?->id,
                        'shift_id' => $day->id, 'source' => 'supervisor',
                        'approval_status' => $d === 0 ? 'draft' : 'approved',
                    ]);
                }
            }
        }

        // Workforce tasks.
        $engineer = $emp('EMP-003');
        foreach ([
            ['فحص تمديدات التكييف — الدور الثاني', $members->first()?->id, null, 'high', 2],
            ['تجهيز منطقة العمل لصب الخرسانة', null, $crew->id, 'medium', 1],
            ['مراجعة مخططات الكهرباء مع الاستشاري', $engineer?->id, null, 'medium', 4],
        ] as [$title, $employeeId, $crewId, $priority, $dueIn]) {
            Task::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'title' => $title],
                ['project_id' => $project?->id, 'employee_id' => $employeeId, 'crew_id' => $crewId,
                    'priority' => $priority, 'status' => 'todo',
                    'due_date' => now()->addDays($dueIn)->toDateString()]
            );
        }

        // Custody: tool, overdue PPE, PPE replacement due later.
        $custody = [
            [$members->first(), 'مثقاب كهربائي', 'tool', now()->subDays(10), now()->addDays(14)],
            [$workers->first(), 'خوذة سلامة', 'ppe', now()->subDays(90), now()->subDays(3)],
            [$workers->get(1), 'حذاء سلامة', 'ppe', now()->subDays(30), now()->addDays(60)],
        ];
        foreach ($custody as [$member, $item, $type, $issued, $due]) {
            if (! $member) {
                continue;
            }
            CustodyRecord::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'employee_id' => $member->id, 'item_name' => $item],
                ['item_type' => $type, 'quantity' => 1, 'issued_on' => $issued->toDateString(),
                    'due_on' => $due->toDateString(), 'condition_out' => 'good', 'status' => 'issued',
                    'signature_note' => 'Demo issue (Sprint 8).']
            );
        }

        // Skills / certifications (one expiring soon).
        $skills = [
            [$engineer, 'PMP — إدارة المشاريع', 'advanced', 'CERT-DEMO-001', now()->subYears(2), now()->addDays(30)],
            [$emp('EMP-009'), 'صيانة تكييف مركزي', 'expert', 'CERT-DEMO-002', now()->subYear(), now()->addDays(200)],
            [$workers->first(), 'تدريب سلامة موقع', 'intermediate', 'CERT-DEMO-003', now()->subMonths(11), now()->addDays(20)],
        ];
        foreach ($skills as [$member, $skill, $level, $number, $issued, $expires]) {
            if (! $member) {
                continue;
            }
            EmployeeSkill::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'employee_id' => $member->id, 'skill' => $skill],
                ['level' => $level, 'cert_number' => $number,
                    'issued_on' => $issued->toDateString(), 'expires_on' => $expires->toDateString(),
                    'status' => 'active']
            );
        }
    }
}
