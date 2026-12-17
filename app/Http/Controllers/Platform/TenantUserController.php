<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantUserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::withoutTenantScope()
            ->with(['role'])
            ->when($request->filled('tenant_id'), fn ($q) => $q->where('tenant_id', $request->tenant_id))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('email', 'like', '%'.$request->q.'%')))
            ->orderBy('tenant_id')->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $tenants = Tenant::orderBy('name')->get()->keyBy('id');
        $users->getCollection()->each(fn ($u) => $u->setRelation('tenantRecord', $tenants->get($u->tenant_id)));

        return view('platform.users.index', compact('users', 'tenants'));
    }

    public function togglePlatformAdmin(Request $request, int $userId): RedirectResponse
    {
        // Unscoped fetch: route-model binding would apply the current
        // tenant scope and 404 users of other tenants.
        $user = User::withoutTenantScope()->findOrFail($userId);

        if ($user->is_platform_admin
            && User::withoutTenantScope()->where('is_platform_admin', true)->count() <= 1) {
            return back()->with('error', tr(
                'لا يمكن إزالة آخر مدير منصة.',
                'Cannot remove the last platform administrator.'
            ));
        }

        $user->forceFill(['is_platform_admin' => ! $user->is_platform_admin])->save();

        return back()->with('success', $user->is_platform_admin
            ? tr('أصبح المستخدم مدير منصة.', 'User is now a platform administrator.')
            : tr('تمت إزالة صلاحية مدير المنصة.', 'Platform administrator access removed.'));
    }
}
