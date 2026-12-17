<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CrmLead;
use App\Models\Reservation;
use App\Models\Unit;
use App\Saas\Payments\DepositCheckout;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Sprint 11 — public online unit booking on the tenant's website.
 * Listing + interactive floor plan (SVG grid by floor/status) + virtual
 * tour gallery (360-ready image slots) + online reservation with a timed
 * hold and deposit payment through the gateway abstraction.
 * Tenant is resolved by ResolveTenant (subdomain/header/default), so each
 * company only ever exposes its own units.
 */
class UnitBookingController extends Controller
{
    private function guardPlan(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('online-booking') && ! $tenant->entitledTo('real-estate')) {
            abort(404);
        }
    }

    public function index(Request $request): View|JsonResponse
    {
        $this->guardPlan();
        Reservation::expireDueHolds();
        $units = Unit::query()->where('published_online', true)
            ->with('development:id,name,name_ar')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->orderBy('floor')->orderBy('code')->get();

        if ($request->wantsJson()) {
            return response()->json(['data' => $units->map(fn ($u) => $this->payload($u))->values()]);
        }

        return view('site.units.index', ['units' => $units, 'tenant' => app(TenantContext::class)->get()]);
    }

    /** Interactive plan data: floors → units with status + grid position. */
    public function planData(): JsonResponse
    {
        $this->guardPlan();
        Reservation::expireDueHolds();
        $units = Unit::query()->where('published_online', true)->orderBy('floor')->orderBy('code')->get();

        return response()->json([
            'floors' => $units->groupBy(fn ($u) => (int) ($u->floor ?? 0))
                ->map(fn ($group, $floor) => ['floor' => $floor,
                    'units' => $group->map(fn ($u) => $this->payload($u))->values()])->values(),
        ]);
    }

    public function show(Unit $unit): View
    {
        $this->guardPlan();
        abort_unless($unit->published_online, 404);
        $unit->load('development');

        return view('site.units.show', ['unit' => $unit, 'tenant' => app(TenantContext::class)->get()]);
    }

    public function reserve(Request $request, Unit $unit, DepositCheckout $checkout): JsonResponse|RedirectResponse
    {
        $this->guardPlan();
        abort_unless($unit->published_online, 404);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'email' => 'nullable|email|max:160',
            'notes' => 'nullable|string|max:1000',
        ]);

        $reservation = DB::transaction(function () use ($unit, $data) {
            $fresh = Unit::query()->lockForUpdate()->findOrFail($unit->id);
            abort_unless($fresh->status === 'available', 422,
                tr('الوحدة لم تعد متاحة', 'This unit is no longer available'));
            $holdHours = (int) config('saas.booking.hold_hours', 48);
            $deposit = $fresh->depositAmount();
            $lead = CrmLead::create([
                'name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null,
                'source' => 'online-booking', 'status' => 'new',
                'notes' => 'Online booking: unit '.$fresh->code,
            ]);

            return Reservation::create([
                'unit_id' => $fresh->id, 'lead_id' => $lead->id, 'source' => 'online',
                'buyer_name' => $data['name'], 'buyer_phone' => $data['phone'],
                'buyer_email' => $data['email'] ?? null, 'notes' => $data['notes'] ?? null,
                'fee' => $deposit, 'deposit_amount' => $deposit, 'currency' => $fresh->currency,
                'reserved_at' => now()->toDateString(),
                'expires_at' => now()->addDays((int) config('saas.booking.reservation_days', 14))->toDateString(),
                'hold_expires_at' => now()->addHours($holdHours),
                'status' => 'active',
            ]);
        });

        $payment = $checkout->start($reservation);
        $payload = [
            'reservationId' => $reservation->id, 'unitCode' => $unit->code,
            'depositAmount' => (float) $reservation->deposit_amount, 'currency' => $reservation->currency,
            'holdExpiresAt' => $reservation->hold_expires_at?->toIso8601String(),
            'payment' => $payment,
        ];

        return $request->wantsJson()
            ? response()->json($payload, 201)
            : redirect()->route('site.units.show', $unit)->with('booking', $payload);
    }

    private function payload(Unit $u): array
    {
        return [
            'id' => $u->id, 'code' => $u->code, 'name' => $u->name, 'type' => $u->type,
            'floor' => $u->floor, 'areaSqm' => $u->area_sqm !== null ? (float) $u->area_sqm : null,
            'rooms' => $u->rooms, 'bathrooms' => $u->bathrooms,
            'price' => (float) $u->price, 'currency' => $u->currency, 'status' => $u->status,
            'depositAmount' => $u->depositAmount(),
            'planX' => $u->plan_x, 'planY' => $u->plan_y,
            'tourImages' => $u->tour_images ?? [],
            'development' => $u->development?->only(['id', 'name', 'name_ar']),
        ];
    }
}
