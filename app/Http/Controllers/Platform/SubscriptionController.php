<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public const STATUSES = ['trial', 'active', 'past_due', 'cancelled'];

    public function index(Request $request): View
    {
        $subscriptions = Subscription::query()
            ->with(['tenant', 'plan'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('tenant', fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')->orWhere('slug', 'like', '%'.$request->q.'%')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('platform.subscriptions.index', compact('subscriptions'));
    }

    public function edit(Subscription $subscription): View
    {
        return view('platform.subscriptions.edit', [
            'subscription' => $subscription->load(['tenant', 'plan']),
            'plans' => Plan::orderBy('sort')->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Plan change = new subscription row (history preserved, old row
     * cancelled). Status/date-only edits update the current row.
     */
    public function update(Request $request, Subscription $subscription): RedirectResponse
    {
        $data = $this->validated($request);

        if ((int) $data['plan_id'] !== (int) $subscription->plan_id) {
            $subscription->update(['status' => 'cancelled']);
            Subscription::create(['tenant_id' => $subscription->tenant_id] + $data);
            $message = tr('تم تغيير الخطة مع حفظ سجل الاشتراك السابق.', 'Plan changed; previous subscription kept in history.');
        } else {
            $subscription->update($data);
            $message = tr('تم تحديث الاشتراك.', 'Subscription updated.');
        }

        return redirect()->route('platform.subscriptions.index')->with('success', $message);
    }

    /** Assign a subscription to a tenant that has none (from tenant detail). */
    public function storeForTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        Subscription::create(['tenant_id' => $tenant->id] + $this->validated($request));

        return back()->with('success', tr('تم إسناد الاشتراك.', 'Subscription assigned.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'trial_ends_at' => ['nullable', 'date'],
            'current_period_start' => ['nullable', 'date'],
            'current_period_end' => ['nullable', 'date', 'after_or_equal:current_period_start'],
        ]);
    }
}
