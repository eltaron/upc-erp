<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint 13 — GPS tracker ingestion endpoint (no session).
 * Devices identify by gps_device_id and must present the shared device key
 * (EQUIPMENT_GPS_KEY env, header X-Device-Key or `key` field). When no key
 * is configured the endpoint refuses device traffic entirely — staff can
 * still record manual pings from the ERP.
 */
class GpsPingController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = (string) config('saas.equipment.gps_key', '');
        $given = (string) ($request->header('X-Device-Key') ?? $request->input('key', ''));
        abort_if($expected === '' || ! hash_equals($expected, $given), 401,
            tr('مفتاح جهاز GPS غير صالح', 'Invalid GPS device key'));

        $data = $request->validate([
            'deviceId' => 'required|string|max:80',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'speedKmh' => 'nullable|numeric|min:0',
            'heading' => 'nullable|integer|between:0,359',
            'operatingHours' => 'nullable|numeric|min:0',
            'recordedAt' => 'nullable|date',
        ]);

        $equipment = Equipment::withoutTenantScope()
            ->where('gps_device_id', $data['deviceId'])->first();
        abort_unless($equipment, 404, tr('جهاز GPS غير مسجل', 'Unknown GPS device'));

        $equipment->recordPing((float) $data['lat'], (float) $data['lng'], [
            'speed_kmh' => $data['speedKmh'] ?? null, 'heading' => $data['heading'] ?? null,
            'operating_hours' => $data['operatingHours'] ?? null, 'source' => 'device',
            'recorded_at' => $data['recordedAt'] ?? now(),
        ]);

        return response()->json(['ok' => true, 'equipmentId' => $equipment->id]);
    }
}
