<?php

namespace App\Http\Controllers;

use App\Support\Boot;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Renders any ERP / portal page by name: /erp/{page}, /portal/{page}
 * (also accepts the legacy "{page}.html" links used inside the UI).
 * ERP pages are permission-checked against the role's modules.
 */
class PageController extends Controller
{
    /** Pages that are not menu modules but belong to one (for permissions) */
    private const ERP_PAGE_MODULE = [
        'project' => 'projects',
        'ai-assistant' => 'dashboard',
        'boq' => 'contracting-boq',
        'variation-orders' => 'contracting-variations',
        'subcontractors' => 'contracting-subcontractors',
        'subcontract-agreements' => 'contracting-subcontracts',
        'progress-certificates' => 'contracting-certificates',
        'warehouses' => 'inventory',
        'finance-reports' => 'finance',
        'developments' => 'real-estate-developments',
        'units' => 'real-estate-units',
        'reservations' => 'real-estate-reservations',
        'sale-contracts' => 'real-estate-sales',
        'installments' => 'real-estate-installments',
        'brokers' => 'real-estate-brokers',
        'commissions' => 'real-estate-brokers',
        'leases' => 'real-estate-leases',
        'real-estate-reports' => 'real-estate-reports',
        'line-items' => 'quotations',
        'client-360' => 'clients',
        'supplier-payments' => 'payments',
        'rent-ledger' => 'real-estate-leases',
        'late-fees' => 'real-estate-installments',
        'hr-insights' => 'employees',
        'workforce' => 'workforce', 'my-work' => 'workforce', 'my-crew' => 'workforce',
        'crews' => 'workforce-crews', 'crew-members' => 'workforce-crews',
        'assignments' => 'workforce-assignments', 'shifts' => 'workforce-shifts',
        'employee-skills' => 'workforce-skills', 'custody' => 'workforce-custody',
        'payslip' => 'payroll',
    ];

    private const PORTAL_ALIASES = ['dashboard' => 'index'];

    public function __invoke(Request $request): View|Response
    {
        // read by name: route defaults (`area`) come after URL parameters positionally
        $area = $request->route('area');
        $page = preg_replace('/\.html$/', '', (string) $request->route('page', 'dashboard'));

        if ($area === 'portal') {
            $view = 'portal.pages.'.(self::PORTAL_ALIASES[$page] ?? $page);
            abort_unless(view()->exists($view) && $page !== 'login', 404);

            return view($view, ['boot' => Boot::portal()]);
        }

        $page = $page === 'index' ? 'dashboard' : $page;
        $view = "erp.pages.$page";
        abort_unless(view()->exists($view) && $page !== 'login', 404);

        $module = self::ERP_PAGE_MODULE[$page] ?? $page;
        if (! $request->user()->canAccess($module)) {
            return response()->view('erp.forbidden', ['boot' => Boot::erp(), 'module' => $module], 403);
        }
        // Sprint 22: the tenant's package must include the module too —
        // a full-access role never opens modules outside the package.
        // (ai-assistant keeps its dashboard role check above, but its
        // entitlement is the ai-assistant module itself.)
        $entitlementModule = $page === 'ai-assistant' ? 'ai-assistant' : $module;
        $tenant = app(\App\Saas\TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo($entitlementModule)) {
            return response()->view('erp.forbidden', ['boot' => Boot::erp(), 'module' => $entitlementModule], 403);
        }

        return view($view, ['boot' => Boot::erp()]);
    }
}
