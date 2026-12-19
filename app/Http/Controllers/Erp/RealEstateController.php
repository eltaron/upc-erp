<?php

namespace App\Http\Controllers\Erp;

use App\Erp\ResourceMapper;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Development;
use App\Models\InstallmentPayment;
use App\Models\InstallmentSchedule;
use App\Models\Lease;
use App\Models\Reservation;
use App\Models\SaleContract;
use App\Models\Unit;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Real-estate actions + reports beyond generic CRUD: reservation
 * conversion/expiry, buyer statement, inventory/pipeline/collections/
 * commissions/rent-due reports. Tenant-scoped via models.
 */
class RealEstateController extends Controller
{
    private function guard(Request $request, string $module = 'real-estate'): void
    {
        $user = $request->user();
        abort_unless($user && ($user->canAccess($module) || $user->canAccess('real-estate')
            || $user->canAccess('reports') || $user->canAccess('finance')), 403);
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('real-estate')) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
    }

    /** Convert an active reservation into a sale contract (+ schedule + commission). */
    public function convertReservation(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'real-estate-reservations');
        $data = $request->validate([
            'clientId' => 'nullable|integer|exists:clients,id',
            'totalPrice' => 'nullable|numeric|min:0.01',
            'downPayment' => 'nullable|numeric|min:0',
            'installmentsCount' => 'nullable|integer|min:0|max:360',
            'installmentFrequency' => 'nullable|in:monthly,quarterly',
            'firstDueDate' => 'nullable|date',
            'contractDate' => 'nullable|date',
            'number' => 'nullable|string|max:50',
        ]);

        $sale = DB::transaction(function () use ($id, $data) {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($id);
            if ($reservation->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => tr('الحجز ليس نشطًا', 'Reservation is not active'),
                ]);
            }
            $clientId = $data['clientId'] ?? $reservation->client_id;
            if (! $clientId) {
                throw ValidationException::withMessages([
                    'clientId' => tr('يلزم عميل لتحويل الحجز إلى بيع', 'A client is required to convert a reservation'),
                ]);
            }
            $unit = $reservation->unit;
            $sale = SaleContract::create([
                'number' => $data['number'] ?? ('SALE-'.str_pad((string) (SaleContract::max('id') + 1), 3, '0', STR_PAD_LEFT)),
                'unit_id' => $unit->id,
                'client_id' => $clientId,
                'broker_id' => $reservation->broker_id,
                'total_price' => $data['totalPrice'] ?? (float) $unit->price,
                'down_payment' => $data['downPayment'] ?? (float) $reservation->fee,
                'currency' => $unit->currency,
                'contract_date' => $data['contractDate'] ?? now()->toDateString(),
                'status' => 'active',
                'installments_count' => $data['installmentsCount'] ?? 0,
                'installment_frequency' => $data['installmentFrequency'] ?? 'monthly',
                'first_due_date' => $data['firstDueDate'] ?? null,
            ]);
            $reservation->forceFill(['status' => 'converted', 'sale_contract_id' => $sale->id])->save();

            return $sale;
        });

        return response()->json(ResourceMapper::for('saleContracts')->toUi($sale->fresh(['unit', 'client'])), 201);
    }

    /** Expire reservations past expiry, releasing their units. */
    public function expireReservations(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-reservations');

        return response()->json(['expired' => Reservation::expireDue()]);
    }

    /** Confirm receipt of an online booking deposit (manual gateway). */
    public function confirmDeposit(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'real-estate-reservations');
        $data = $request->validate(['method' => 'nullable|string|max:30', 'reference' => 'nullable|string|max:120']);
        $reservation = Reservation::query()->findOrFail($id);
        app(\App\Saas\Payments\DepositCheckout::class)
            ->markPaid($reservation, $data['method'] ?? 'transfer', $data['reference'] ?? null);

        return response()->json(['id' => $reservation->id, 'depositStatus' => 'paid',
            'holdExpiresAt' => $reservation->fresh()->hold_expires_at?->toIso8601String()]);
    }

    /** Buyer statement for one sale contract. */
    public function statement(Request $request, int $id): JsonResponse
    {
        $this->guard($request, 'real-estate-sales');
        $sale = SaleContract::query()->with(['unit', 'client'])->findOrFail($id);

        return response()->json($sale->statement() + [
            'clientName' => $sale->client?->name,
            'payments' => $sale->installmentPayments()->orderBy('paid_at')->get()->map(fn ($p) => [
                'id' => $p->id, 'amount' => (float) $p->amount,
                'paidAt' => $p->paid_at?->toDateString(), 'method' => $p->method,
                'reference' => $p->reference,
            ])->all(),
        ]);
    }

    /** Inventory availability by development + status. */
    public function inventory(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-reports');
        $units = Unit::query()->get();
        $developments = Development::query()->get()->map(function ($d) use ($units) {
            $mine = $units->where('development_id', $d->id);

            return [
                'developmentId' => $d->id, 'development' => $d->name, 'code' => $d->code,
                'total' => $mine->count(),
                'byStatus' => collect(Unit::STATUSES)->mapWithKeys(fn ($s) => [$s => $mine->where('status', $s)->count()])->all(),
                'availableValue' => round($mine->where('status', 'available')->sum(fn ($u) => (float) $u->price), 2),
            ];
        })->values();

        return response()->json([
            'developments' => $developments,
            'totals' => [
                'units' => $units->count(),
                'byStatus' => collect(Unit::STATUSES)->mapWithKeys(fn ($s) => [$s => $units->where('status', $s)->count()])->all(),
                'availableValue' => round($units->where('status', 'available')->sum(fn ($u) => (float) $u->price), 2),
            ],
        ]);
    }

    /** Sales pipeline: reservations by status + conversion + sales totals. */
    public function pipeline(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-reports');
        $reservations = Reservation::query()->get();
        $converted = $reservations->where('status', 'converted')->count();
        $closed = $reservations->whereIn('status', ['converted', 'cancelled', 'expired'])->count();
        $sales = SaleContract::query()->whereIn('status', ['active', 'completed'])->get();

        return response()->json([
            'reservationsByStatus' => collect(Reservation::STATUSES)
                ->mapWithKeys(fn ($s) => [$s => $reservations->where('status', $s)->count()])->all(),
            'conversionRate' => $closed > 0 ? round($converted / $closed * 100, 1) : null,
            'salesCount' => $sales->count(),
            'salesValue' => round($sales->sum(fn ($s) => (float) $s->total_price), 2),
            'activeReservations' => $reservations->where('status', 'active')->map(fn ($r) => [
                'id' => $r->id, 'number' => $r->number, 'unitCode' => $r->unit?->code,
                'clientName' => $r->client?->name, 'expiresAt' => $r->expires_at?->toDateString(),
            ])->values()->all(),
        ]);
    }

    /** Collections: due this month, overdue, collected (month + total). */
    public function collections(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-reports');
        $month = $request->input('month', now()->format('Y-m'));
        $schedules = InstallmentSchedule::query()->with('saleContract.unit', 'saleContract.client')->get();
        $dueThisMonth = $schedules->filter(fn ($s) => $s->due_date->format('Y-m') === $month);
        $overdue = $schedules->filter(fn ($s) => $s->isOverdue());
        $payments = InstallmentPayment::query()->get();

        return response()->json([
            'month' => $month,
            'dueThisMonth' => round($dueThisMonth->sum(fn ($s) => (float) $s->amount), 2),
            'dueThisMonthRemaining' => round($dueThisMonth->sum(fn ($s) => $s->remaining()), 2),
            'overdueTotal' => round($overdue->sum(fn ($s) => $s->remaining()), 2),
            'overdueCount' => $overdue->count(),
            'collectedThisMonth' => round($payments
                ->filter(fn ($p) => $p->paid_at && $p->paid_at->format('Y-m') === $month)
                ->sum(fn ($p) => (float) $p->amount), 2),
            'collectedTotal' => round($payments->sum(fn ($p) => (float) $p->amount), 2),
            'overdue' => $overdue->sortBy('due_date')->map(fn ($s) => [
                'scheduleId' => $s->id, 'saleContractId' => $s->sale_contract_id,
                'unitCode' => $s->saleContract?->unit?->code,
                'clientName' => $s->saleContract?->client?->name,
                'dueDate' => $s->due_date->toDateString(), 'remaining' => $s->remaining(),
            ])->values()->all(),
        ]);
    }

    /** Broker commissions payable by status + per broker. */
    public function commissions(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-reports');
        $commissions = Commission::query()->with('broker:id,name')->get();

        return response()->json([
            'byStatus' => collect(Commission::STATUSES)->mapWithKeys(fn ($s) => [
                $s => round($commissions->where('status', $s)->sum(fn ($c) => (float) $c->amount), 2),
            ])->all(),
            'payable' => round($commissions->whereIn('status', ['pending', 'approved'])->sum(fn ($c) => (float) $c->amount), 2),
            'brokers' => $commissions->groupBy('broker_id')->map(fn ($g) => [
                'brokerId' => (int) $g->first()->broker_id,
                'broker' => $g->first()->broker?->name,
                'pending' => round($g->where('status', 'pending')->sum(fn ($c) => (float) $c->amount), 2),
                'approved' => round($g->where('status', 'approved')->sum(fn ($c) => (float) $c->amount), 2),
                'paid' => round($g->where('status', 'paid')->sum(fn ($c) => (float) $c->amount), 2),
            ])->values()->all(),
        ]);
    }

    /** Active leases with next rent due date, soonest first. */
    public function rentDue(Request $request): JsonResponse
    {
        $this->guard($request, 'real-estate-reports');
        $leases = Lease::query()->where('status', 'active')->with(['unit:id,code', 'client:id,name'])->get()
            ->map(fn ($l) => [
                'leaseId' => $l->id, 'number' => $l->number, 'unitCode' => $l->unit?->code,
                'clientName' => $l->client?->name, 'rent' => (float) $l->rent_amount,
                'frequency' => $l->frequency, 'currency' => $l->currency,
                'nextDueDate' => $l->nextDueDate(), 'endDate' => $l->end_date?->toDateString(),
            ])->sortBy('nextDueDate')->values();

        return response()->json([
            'leases' => $leases,
            'monthlyRentTotal' => round(Lease::query()->where('status', 'active')->get()
                ->sum(fn ($l) => (float) $l->rent_amount / (Lease::FREQUENCIES[$l->frequency] ?? 1)), 2),
        ]);
    }
}
