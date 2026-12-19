<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentMaintenanceSchedule;
use App\Models\EquipmentWorkOrder;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint 13 — equipment GPS + preventive maintenance (staff API).
 * Trackers post to the public device endpoint (routes/web.php /gps/ping)
 * with the shared device key; staff use these endpoints for the map,
 * schedules, work orders and alerts.
 */
class EquipmentTrackingController extends Controller
{
    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('equipment-tracking') && ! $tenant->entitledTo('fleet')) {
            abort(403, tr('تتبع المعدات غير مشمول في خطة الاشتراك', 'Equipment tracking is not included in your plan'));
        }
    }

    /** Map data: every tracked item with last position + due flags. */
    public function mapData(): JsonResponse
    {
        $this->guard();
        $rows = Equipment::query()->with('maintenanceSchedules')->orderBy('code')->get();

        return response()->json(['data' => $rows->map(fn ($e) => [
            'id' => $e->id, 'code' => $e->code, 'name' => $e->getTranslation('name', app()->getLocale(), false),
            'status' => $e->status, 'location' => $e->location,
            'lat' => $e->last_lat !== null ? (float) $e->last_lat : null,
            'lng' => $e->last_lng !== null ? (float) $e->last_lng : null,
            'lastPingAt' => $e->last_ping_at?->toIso8601String(),
            'operatingHours' => (float) $e->operating_hours,
            'maintenanceDue' => $e->maintenanceSchedules->contains(fn ($s) => $s->isDue()),
        ])->values()]);
    }

    public function ping(Request $request, int $id): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180',
            'speedKmh' => 'nullable|numeric|min:0', 'heading' => 'nullable|integer|between:0,359',
            'operatingHours' => 'nullable|numeric|min:0',
        ]);
        $equipment = Equipment::query()->findOrFail($id);
        $equipment->recordPing((float) $data['lat'], (float) $data['lng'], [
            'speed_kmh' => $data['speedKmh'] ?? null, 'heading' => $data['heading'] ?? null,
            'operating_hours' => $data['operatingHours'] ?? null, 'source' => 'manual',
        ]);

        return response()->json(['id' => $equipment->id, 'lastPingAt' => $equipment->fresh()->last_ping_at?->toIso8601String()]);
    }

    public function history(int $id): JsonResponse
    {
        $this->guard();
        $equipment = Equipment::query()->findOrFail($id);

        return response()->json(['data' => $equipment->locations()->limit(200)->get()
            ->map(fn ($p) => ['lat' => (float) $p->lat, 'lng' => (float) $p->lng,
                'speedKmh' => $p->speed_kmh !== null ? (float) $p->speed_kmh : null,
                'recordedAt' => $p->recorded_at?->toIso8601String()])->values()]);
    }

    public function storeSchedule(Request $request): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'equipmentId' => 'required|integer', 'title' => 'required|string|max:160',
            'intervalDays' => 'nullable|integer|min:1', 'intervalHours' => 'nullable|numeric|min:1',
            'lastDoneOn' => 'nullable|date', 'lastDoneHours' => 'nullable|numeric|min:0',
        ]);
        abort_unless($data['intervalDays'] ?? $data['intervalHours'] ?? null, 422,
            tr('حدد فترة بالأيام أو بساعات التشغيل', 'Set an interval in days or operating hours'));
        $equipment = Equipment::query()->findOrFail($data['equipmentId']);
        $schedule = EquipmentMaintenanceSchedule::create([
            'equipment_id' => $equipment->id, 'title' => $data['title'],
            'interval_days' => $data['intervalDays'] ?? null, 'interval_hours' => $data['intervalHours'] ?? null,
            'last_done_on' => $data['lastDoneOn'] ?? now()->toDateString(),
            'last_done_hours' => $data['lastDoneHours'] ?? (float) $equipment->operating_hours,
            'status' => 'active',
        ]);

        return response()->json($this->schedulePayload($schedule), 201);
    }

    /** Due/overdue preventive maintenance + stale GPS alerts. */
    public function alerts(): JsonResponse
    {
        $this->guard();
        $due = EquipmentMaintenanceSchedule::query()->where('status', 'active')
            ->with('equipment:id,code,operating_hours')->get()
            ->filter(fn ($s) => $s->isDue() || ($s->dueInDays() !== null && $s->dueInDays() <= 7));
        $stale = Equipment::query()->whereNotNull('gps_device_id')
            ->where(fn ($q) => $q->whereNull('last_ping_at')->orWhere('last_ping_at', '<', now()->subDay()))
            ->get();

        return response()->json([
            'maintenance' => $due->map(fn ($s) => $this->schedulePayload($s))->values(),
            'staleGps' => $stale->map(fn ($e) => ['id' => $e->id, 'code' => $e->code,
                'lastPingAt' => $e->last_ping_at?->toIso8601String()])->values(),
        ]);
    }

    public function storeWorkOrder(Request $request): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'equipmentId' => 'required|integer', 'scheduleId' => 'nullable|integer',
            'title' => 'required|string|max:200',
            'type' => 'nullable|string|in:preventive,corrective,inspection',
            'priority' => 'nullable|string|in:low,normal,high,urgent',
            'technicianId' => 'nullable|integer', 'dueOn' => 'nullable|date',
        ]);
        $order = EquipmentWorkOrder::create([
            'equipment_id' => Equipment::query()->findOrFail($data['equipmentId'])->id,
            'schedule_id' => $data['scheduleId'] ?? null, 'title' => $data['title'],
            'type' => $data['type'] ?? 'preventive', 'priority' => $data['priority'] ?? 'normal',
            'technician_id' => $data['technicianId'] ?? null, 'due_on' => $data['dueOn'] ?? null,
            'status' => 'open',
        ]);

        return response()->json(['id' => $order->id, 'status' => $order->status], 201);
    }

    public function completeWorkOrder(Request $request, int $id): JsonResponse
    {
        $this->guard();
        $data = $request->validate(['cost' => 'nullable|numeric|min:0', 'notes' => 'nullable|string|max:2000']);
        $order = EquipmentWorkOrder::query()->findOrFail($id);
        abort_if($order->status === 'done', 422, tr('أمر العمل منجز بالفعل', 'Work order already done'));
        $order->complete($data['cost'] ?? null, $data['notes'] ?? null);

        return response()->json(['id' => $order->id, 'status' => 'done',
            'nextDueOn' => $order->schedule?->fresh()->next_due_on?->toDateString()]);
    }

    private function schedulePayload(EquipmentMaintenanceSchedule $s): array
    {
        return [
            'id' => $s->id, 'equipmentId' => $s->equipment_id,
            'equipmentCode' => $s->equipment?->code, 'title' => $s->title,
            'intervalDays' => $s->interval_days,
            'intervalHours' => $s->interval_hours !== null ? (float) $s->interval_hours : null,
            'nextDueOn' => $s->next_due_on?->toDateString(),
            'nextDueHours' => $s->next_due_hours !== null ? (float) $s->next_due_hours : null,
            'due' => $s->isDue(), 'dueInDays' => $s->dueInDays(),
        ];
    }
}
