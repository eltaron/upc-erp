<?php

namespace App\Http\Controllers\Platform;

use App\Erp\Registry;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('platform.plans.index', [
            'plans' => Plan::with('prices')->withCount('subscriptions')->orderBy('sort')->orderBy('price_monthly')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('platform.plans.create', ['modules' => self::moduleKeys(), 'plan' => new Plan(['currency' => 'SAR', 'trial_days' => 14, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = Plan::create($this->validated($request));
        $this->syncPrices($request, $plan);

        return redirect()->route('platform.plans.index')->with('success', tr('تم إنشاء الخطة.', 'Plan created.'));
    }

    public function edit(Plan $plan): View
    {
        return view('platform.plans.edit', ['plan' => $plan, 'modules' => self::moduleKeys()]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->validated($request, $plan));
        $this->syncPrices($request, $plan);

        return redirect()->route('platform.plans.index')->with('success', tr('تم تحديث الخطة.', 'Plan updated.'));
    }

    /**
     * Regional prices (prices[SA], prices[EG], …). Blank = leave/remove
     * that market's row so billing falls back. The default market also
     * mirrors into plans.price_monthly/currency for backward compat.
     */
    private function syncPrices(Request $request, Plan $plan): void
    {
        $data = $request->validate([
            'prices' => ['nullable', 'array'],
            'prices.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);
        foreach (config('saas.markets', []) as $market => $config) {
            $amount = $data['prices'][$market] ?? null;
            if ($amount === null || $amount === '') {
                if ($request->has('prices')) {
                    $plan->prices()->where('market', $market)->delete();
                }
                continue;
            }
            $plan->prices()->updateOrCreate(
                ['market' => $market],
                ['currency' => $config['currency'], 'price_monthly' => $amount]
            );
            if ($market === strtoupper(config('saas.default_market', 'SA'))) {
                $plan->update(['price_monthly' => $amount, 'currency' => $config['currency']]);
            }
        }
    }

    /** Deactivate/reactivate without touching existing subscriptions. */
    public function toggleActive(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('success', $plan->is_active
            ? tr('تم تفعيل الخطة.', 'Plan activated.')
            : tr('تم إيقاف الخطة؛ الاشتراكات الحالية كما هي.', 'Plan deactivated; existing subscriptions are unchanged.'));
    }

    /** Registry modules + nav/group keys plans may grant (dashboard, crm, cms…). */
    public static function moduleKeys(): array
    {
        $nav = collect(config('upc.erp_nav', []))->flatMap(fn ($s) => collect($s['items'])->pluck(0));

        return collect(Registry::modules())->merge($nav)
            ->merge(['cms', 'crm', 'finance', 'hr'])
            ->unique()->sort()->values()->all();
    }

    private function validated(Request $request, ?Plan $plan = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:63', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('plans', 'slug')->ignore($plan?->id)],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'all_modules' => ['nullable', 'boolean'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', Rule::in(self::moduleKeys())],
            'limit_users' => ['nullable', 'integer', 'min:1'],
            'limit_clients' => ['nullable', 'integer', 'min:1'],
            'limit_units' => ['nullable', 'integer', 'min:1'],
            'limit_projects' => ['nullable', 'integer', 'min:1'],
            'limit_storage_mb' => ['nullable', 'integer', 'min:1'],
        ]);

        return [
            'name' => $data['name'],
            'slug' => $data['slug'],
            'price_monthly' => $data['price_monthly'],
            'currency' => strtoupper($data['currency']),
            'trial_days' => $data['trial_days'],
            'sort' => $data['sort'] ?? 0,
            'is_active' => $request->boolean('is_active'),
            'modules' => $request->boolean('all_modules') ? ['*'] : array_values($data['modules'] ?? []),
            'limits' => [
                'users' => $data['limit_users'] ?? null,
                'clients' => $data['limit_clients'] ?? null,
                'projects' => $data['limit_projects'] ?? null,
                'units' => $data['limit_units'] ?? null,
                'storage_mb' => $data['limit_storage_mb'] ?? null,
            ],
        ];
    }
}
