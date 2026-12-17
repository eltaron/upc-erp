<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\MaintenanceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint 12 — owner after-sales maintenance from the client portal.
 * Owners only ever see/act on their own requests and units they bought.
 */
class MaintenanceController extends Controller
{
    private function client(Request $request): Client
    {
        return $request->user('client');
    }

    public function index(Request $request): JsonResponse
    {
        $rows = MaintenanceRequest::query()->where('client_id', $this->client($request)->id)
            ->with(['unit:id,code,name', 'technician:id,name'])
            ->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn ($r) => $this->payload($r))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $data = $request->validate([
            'unitId' => 'required|integer',
            'category' => 'nullable|string|in:'.implode(',', MaintenanceRequest::CATEGORIES),
            'priority' => 'nullable|string|in:'.implode(',', MaintenanceRequest::PRIORITIES),
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:2000',
        ]);
        // The unit must be one this owner actually bought.
        $sale = $client->saleContracts()->where('unit_id', $data['unitId'])
            ->where('status', '!=', 'cancelled')->first();
        abort_unless($sale, 403, tr('هذه الوحدة ليست من وحداتك', 'This unit is not one of yours'));

        $row = MaintenanceRequest::create([
            'tenant_id' => $client->tenant_id, 'client_id' => $client->id,
            'unit_id' => $data['unitId'], 'sale_contract_id' => $sale->id,
            'category' => $data['category'] ?? 'general', 'priority' => $data['priority'] ?? 'normal',
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'status' => 'open',
        ]);

        return response()->json($this->payload($row->fresh()), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $row = MaintenanceRequest::query()->where('client_id', $this->client($request)->id)
            ->with(['unit:id,code,name', 'technician:id,name'])->findOrFail($id);

        return response()->json(array_merge($this->payload($row), [
            'timeline' => $row->updates()->where('visible_to_client', true)->get()
                ->map(fn ($u) => ['status' => $u->status, 'body' => $u->body,
                    'authorType' => $u->author_type, 'at' => $u->created_at?->toIso8601String()])->values(),
        ]));
    }

    public function rate(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);
        $row = MaintenanceRequest::query()->where('client_id', $this->client($request)->id)->findOrFail($id);
        abort_unless(in_array($row->status, ['resolved', 'closed'], true), 422,
            tr('يمكن التقييم بعد حل الطلب', 'You can rate after the request is resolved'));
        $row->forceFill(['satisfaction_rating' => $data['rating'],
            'satisfaction_comment' => $data['comment'] ?? null])->save();
        $row->logUpdate('client', $this->client($request)->id, $row->status, 'تقييم العميل: '.$data['rating'].'/5');

        return response()->json($this->payload($row->fresh()));
    }

    private function payload(MaintenanceRequest $r): array
    {
        return [
            'id' => $r->id, 'number' => $r->number, 'title' => $r->title,
            'category' => $r->category, 'priority' => $r->priority, 'status' => $r->status,
            'underWarranty' => (bool) $r->under_warranty,
            'unit' => $r->unit?->only(['id', 'code', 'name']),
            'technician' => $r->technician?->only(['id', 'name']),
            'slaDueAt' => $r->sla_due_at?->toIso8601String(), 'slaBreached' => $r->isSlaBreached(),
            'resolvedAt' => $r->resolved_at?->toIso8601String(),
            'satisfactionRating' => $r->satisfaction_rating,
            'createdAt' => $r->created_at?->toIso8601String(),
        ];
    }
}
