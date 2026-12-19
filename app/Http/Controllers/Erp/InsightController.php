<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\Contract;
use App\Models\CrmContact;
use App\Models\Deal;
use App\Models\Employee;
use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Unit;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dashboard KPIs, global search, CSV exports, notifications center. */
class InsightController extends Controller
{
    private function entitled(string $module): bool
    {
        $tenant = app(TenantContext::class)->get();

        return ! $tenant || $tenant->entitledTo($module);
    }

    private function can(Request $request, string $module): bool
    {
        return $request->user()->canAccess($module) && $this->entitled($module);
    }

    /** Role/plan-aware KPI payload for the ERP dashboard widgets. */
    public function dashboardKpis(Request $request): JsonResponse
    {
        $today = now()->startOfDay();
        $kpis = [];

        if ($this->can($request, 'crm-pipeline')) {
            $open = Deal::open();
            $kpis['pipeline'] = [
                'openValue' => round((float) (clone $open)->sum('value'), 2),
                'weightedValue' => round((float) (clone $open)->sum(DB::raw('value * probability / 100')), 2),
                'openDeals' => (clone $open)->count(),
                'wonThisMonth' => Deal::where('stage', 'won')->whereBetween('updated_at', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()])->count(),
            ];
        }
        if ($this->can($request, 'invoices')) {
            $openInvoices = Invoice::whereNotIn('status', ['paid', 'cancelled', 'draft']);
            $kpis['receivables'] = [
                'outstanding' => round((float) (clone $openInvoices)->sum(DB::raw('total - paid')), 2),
                'overdue' => round((float) (clone $openInvoices)->whereDate('due_date', '<', $today)->sum(DB::raw('total - paid')), 2),
                'overdueCount' => (clone $openInvoices)->whereDate('due_date', '<', $today)->count(),
                'collectionsThisMonth' => round((float) Payment::whereBetween('date', [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()])->sum('amount'), 2),
            ];
        }
        if ($this->can($request, 'projects')) {
            $kpis['projects'] = [
                'active' => Project::where('status', 'active')->count(),
                'activeValue' => round((float) Project::where('status', 'active')->sum('contract_value'), 2),
                'endingSoon' => Project::where('status', 'active')->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])->count(),
            ];
        }
        if ($this->can($request, 'real-estate-units')) {
            $kpis['realEstate'] = [
                'unitsAvailable' => Unit::where('status', 'available')->count(),
                'unitsTotal' => Unit::count(),
                'installmentsOverdue' => round((float) InstallmentSchedule::whereColumn('paid_amount', '<', 'amount')
                    ->whereDate('due_date', '<', $today)->sum(DB::raw('amount - paid_amount')), 2),
                'leasesExpiringSoon' => Lease::where('status', 'active')
                    ->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(60)->toDateString()])->count(),
            ];
        }
        if ($this->can($request, 'employees')) {
            $until = $today->copy()->addDays(60)->toDateString();
            $kpis['hr'] = [
                'employees' => Employee::where('status', 'active')->count(),
                'expiryAlerts' => Employee::where('status', 'active')->where(fn ($q) => $q
                    ->where(fn ($w) => $w->whereNotNull('iqama_expiry')->whereDate('iqama_expiry', '<=', $until))
                    ->orWhere(fn ($w) => $w->whereNotNull('passport_expiry')->whereDate('passport_expiry', '<=', $until))
                    ->orWhere(fn ($w) => $w->whereNotNull('contract_end_date')->whereDate('contract_end_date', '<=', $until)))->count(),
            ];
        }
        if ($this->can($request, 'crm-activities')) {
            $kpis['activities'] = [
                'overdue' => Activity::where('done', false)->whereDate('date', '<', $today)->count(),
                'today' => Activity::where('done', false)->whereDate('date', $today)->count(),
            ];
        }
        if ($this->can($request, 'contracts')) {
            $kpis['contracts'] = [
                'expiringSoon' => Contract::whereNotIn('status', ['cancelled', 'completed'])
                    ->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(60)->toDateString()])->count(),
            ];
        }
        $kpis['notifications'] = [
            'unread' => AppNotification::for($request->user())->whereNull('client_id')->whereNull('read_at')->count(),
        ];

        return response()->json(['date' => $today->toDateString(), 'kpis' => $kpis]);
    }

    /** Tenant-scoped, permission-filtered global search. */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => 'required|string|min:2|max:100']);
        $q = trim($data['q']);
        $like = '%'.$q.'%';
        $out = [];
        $add = function (string $type, string $module, $rows, callable $label, callable $sub, callable $href) use (&$out, $request) {
            if (! $this->can($request, $module)) {
                return;
            }
            foreach ($rows() as $r) {
                $icons = ['client' => 'fa-solid fa-user-tie', 'contact' => 'fa-solid fa-address-book', 'project' => 'fa-solid fa-diagram-project', 'unit' => 'fa-solid fa-door-open', 'invoice' => 'fa-solid fa-file-invoice-dollar', 'deal' => 'fa-solid fa-diagram-next', 'employee' => 'fa-solid fa-id-badge'];
                $out[] = ['type' => $type, 'id' => $r->id, 'label' => $label($r), 'title' => $label($r), 'sub' => $sub($r), 'subtitle' => $sub($r), 'icon' => $icons[$type] ?? 'fa-solid fa-magnifying-glass', 'href' => $href($r)];
            }
        };

        $add('client', 'clients',
            fn () => Client::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('name_ar', 'like', $like)->orWhere('email', 'like', $like))->limit(8)->get(),
            fn ($r) => $r->name, fn ($r) => $r->email, fn ($r) => 'client-360?id='.$r->id);
        $add('contact', 'crm-contacts',
            fn () => CrmContact::with('company:id,name')->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))->limit(8)->get(),
            fn ($r) => $r->name, fn ($r) => $r->company?->name, fn ($r) => 'crm-contacts?q='.urlencode($r->name));
        $add('project', 'projects',
            fn () => Project::where(fn ($w) => $w->where('code', 'like', $like)->orWhere('title', 'like', $like))->limit(8)->get(),
            fn ($r) => is_array($r->title) ? ($r->title[app()->getLocale()] ?? $r->title['ar'] ?? $r->code) : $r->title,
            fn ($r) => $r->code, fn ($r) => 'project?id='.$r->id);
        $add('unit', 'real-estate-units',
            fn () => Unit::where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like))->limit(8)->get(),
            fn ($r) => $r->code, fn ($r) => $r->status, fn ($r) => 'units?q='.urlencode($r->code));
        $add('invoice', 'invoices',
            fn () => Invoice::where('number', 'like', $like)->limit(8)->get(),
            fn ($r) => $r->number, fn ($r) => number_format((float) $r->total, 2), fn ($r) => 'invoices?q='.urlencode($r->number));
        $add('deal', 'crm-pipeline',
            fn () => Deal::where(fn ($w) => $w->where('title', 'like', $like)->orWhere('company', 'like', $like))->limit(8)->get(),
            fn ($r) => $r->title, fn ($r) => $r->company.' · '.$r->stage, fn ($r) => 'crm-pipeline');
        $add('employee', 'employees',
            fn () => Employee::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like))->limit(8)->get(),
            fn ($r) => $r->name, fn ($r) => $r->position, fn ($r) => 'employees?q='.urlencode($r->name));

        return response()->json(['q' => $q, 'results' => array_slice($out, 0, 40)]);
    }

    /* ---------------- Notifications center ---------------- */

    public function notifications(Request $request): JsonResponse
    {
        $rows = AppNotification::for($request->user())->whereNull('client_id')
            ->latest()->limit(100)->get();

        return response()->json([
            'unread' => $rows->whereNull('read_at')->count(),
            'data' => $rows->map(fn ($n) => [
                'id' => $n->id, 'icon' => $n->icon, 'title' => $n->title, 'link' => $n->link,
                'read' => $n->read_at !== null, 'date' => $n->created_at?->toDateTimeString(),
            ])->values(),
        ]);
    }

    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        $n = AppNotification::for($request->user())->whereNull('client_id')->findOrFail($id);
        $n->forceFill(['read_at' => now()])->save();

        return response()->json(['ok' => true, 'unread' => AppNotification::for($request->user())->whereNull('client_id')->whereNull('read_at')->count()]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $n = AppNotification::for($request->user())->whereNull('client_id')->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true, 'marked' => $n, 'unread' => 0]);
    }

    /* ---------------- CSV exports ---------------- */

    public function export(Request $request, string $report): StreamedResponse
    {
        $defs = [
            'aging' => ['invoices', fn () => $this->agingRows()],
            'units' => ['real-estate-units', fn () => Unit::with('development:id,name')->orderBy('code')->get()->map(fn ($u) => [
                $u->code, $u->development?->name, $u->type, $u->status, $u->area_sqm, $u->price, $u->currency,
            ])->all(), ['code', 'development', 'type', 'status', 'area_sqm', 'price', 'currency']],
            'installments-overdue' => ['real-estate-installments', fn () => InstallmentSchedule::with(['saleContract.unit:id,code', 'saleContract.client:id,name'])
                ->whereColumn('paid_amount', '<', 'amount')->whereDate('due_date', '<', now()->startOfDay())
                ->orderBy('due_date')->get()->map(fn ($s) => [
                    $s->saleContract?->number, $s->saleContract?->unit?->code, $s->saleContract?->client?->name,
                    $s->sequence, $s->due_date->toDateString(), $s->amount, $s->paid_amount, $s->remaining(),
                ])->all(), ['contract', 'unit', 'client', 'sequence', 'due_date', 'amount', 'paid', 'remaining']],
            'crm-contacts' => ['crm-contacts', fn () => CrmContact::with('company:id,name')->orderBy('id')->get()->map(fn ($c) => [
                $c->name, $c->company?->name, $c->job_title, $c->phone, $c->email, $c->location,
            ])->all(), ['name', 'company', 'job_title', 'phone', 'email', 'location']],
        ];
        abort_unless(isset($defs[$report]), 404);
        [$module, $rowsFn] = $defs[$report];
        abort_unless($this->can($request, $module), 403);
        $header = $defs[$report][2] ?? ['client', 'current', 'days_1_30', 'days_31_60', 'days_61_90', 'days_90_plus', 'total'];
        $rows = $rowsFn();

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel UTF-8 BOM
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $report.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function agingRows(): array
    {
        $today = now()->startOfDay();
        $buckets = [];
        foreach (Invoice::with('client:id,name')->whereNotIn('status', ['paid', 'cancelled', 'draft'])->get() as $inv) {
            $balance = $inv->balance();
            if ($balance <= 0) {
                continue;
            }
            $days = $inv->due_date ? (int) $inv->due_date->diffInDays($today, false) : 0;
            $bucket = $days <= 0 ? 1 : ($days <= 30 ? 2 : ($days <= 60 ? 3 : ($days <= 90 ? 4 : 5)));
            $name = $inv->client?->name ?? '#'.$inv->client_id;
            $buckets[$name] ??= [$name, 0, 0, 0, 0, 0, 0];
            $buckets[$name][$bucket] = round($buckets[$name][$bucket] + $balance, 2);
            $buckets[$name][6] = round($buckets[$name][6] + $balance, 2);
        }

        return array_values($buckets);
    }
}
