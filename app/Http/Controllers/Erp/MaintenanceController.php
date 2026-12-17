<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\MaintenanceRequest;
use App\Models\Warranty;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint 12 — staff side of after-sales maintenance: queue with SLA
 * breaches, technician assignment (workforce), status flow, warranties.
 */
class MaintenanceController extends Controller
{
    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('maintenance') && ! $tenant->entitledTo('real-estate')) {
            abort(403, tr('وحدة الصيانة غير مشمولة في خطة الاشتراك', 'Maintenance is not included in your plan'));
        }
    }

    public function index(Request $request): JsonResponse
    {
        $this->guard();
        $rows = MaintenanceRequest::query()
            ->with(['unit:id,code', 'client:id,name', 'technician:id,name,workforce_type'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('priority'), fn ($q, $p) => $q->where('priority', $p))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderBy('sla_due_at')->limit(200)->get();

        return response()->json([
            'data' => $rows->map(fn ($r) => $this->payload($r))->values(),
            'summary' => [
                'open' => MaintenanceRequest::whereIn('status', ['open', 'assigned', 'in_progress', 'on_hold'])->count(),
                'slaBreached' => MaintenanceRequest::whereIn('status', ['open', 'assigned', 'in_progress', 'on_hold'])
                    ->where('sla_due_at', '<', now())->count(),
                'avgRating' => round((float) MaintenanceRequest::whereNotNull('satisfaction_rating')
                    ->avg('satisfaction_rating'), 2),
            ],
        ]);
    }

    public function assign(Request $request, int $id): JsonResponse
    {
        $this->guard();
        $data = $request->validate(['technicianId' => 'required|integer']);
        $technician = Employee::query()->findOrFail($data['technicianId']);
        $row = MaintenanceRequest::query()->findOrFail($id);
        $row->forceFill(['technician_id' => $technician->id,
            'status' => $row->status === 'open' ? 'assigned' : $row->status])->save();
        $row->logUpdate('staff', $request->user()->id, $row->status, 'تم تعيين الفني: '.$technician->name);

        return response()->json($this->payload($row->fresh()));
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'status' => 'required|string|in:'.implode(',', MaintenanceRequest::STATUSES),
            'note' => 'nullable|string|max:2000',
            'cost' => 'nullable|numeric|min:0',
            'visibleToClient' => 'nullable|boolean',
        ]);
        $row = MaintenanceRequest::query()->findOrFail($id);
        $row->forceFill(array_filter([
            'status' => $data['status'],
            'cost' => $data['cost'] ?? null,
        ], fn ($v) => $v !== null))->save();
        $row->logUpdate('staff', $request->user()->id, $data['status'],
            $data['note'] ?? null, $data['visibleToClient'] ?? true);

        return response()->json($this->payload($row->fresh()));
    }

    public function storeWarranty(Request $request): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'unitId' => 'required|integer', 'saleContractId' => 'nullable|integer',
            'clientId' => 'nullable|integer',
            'scope' => 'nullable|string|in:'.implode(',', Warranty::SCOPES),
            'startsOn' => 'required|date', 'endsOn' => 'required|date|after:startsOn',
            'terms' => 'nullable|string|max:2000',
        ]);
        $warranty = Warranty::create([
            'unit_id' => $data['unitId'], 'sale_contract_id' => $data['saleContractId'] ?? null,
            'client_id' => $data['clientId'] ?? null, 'scope' => $data['scope'] ?? 'general',
            'starts_on' => $data['startsOn'], 'ends_on' => $data['endsOn'],
            'terms' => $data['terms'] ?? null, 'status' => 'active',
        ]);

        return response()->json(['id' => $warranty->id, 'scope' => $warranty->scope,
            'endsOn' => $warranty->ends_on->toDateString()], 201);
    }

    private function payload(MaintenanceRequest $r): array
    {
        return [
            'id' => $r->id, 'title' => $r->title, 'category' => $r->category,
            'priority' => $r->priority, 'status' => $r->status,
            'underWarranty' => (bool) $r->under_warranty,
            'unit' => $r->unit?->only(['id', 'code']),
            'client' => $r->client?->only(['id', 'name']),
            'technician' => $r->technician?->only(['id', 'name']),
            'slaDueAt' => $r->sla_due_at?->toIso8601String(), 'slaBreached' => $r->isSlaBreached(),
            'satisfactionRating' => $r->satisfaction_rating, 'cost' => (float) $r->cost,
        ];
    }
}
