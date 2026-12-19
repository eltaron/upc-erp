<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\Boot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sign-in / sign-out for both areas (route default `area` = erp | portal):
 *   erp    → guard web    (users,   active status)
 *   portal → guard client (clients, portal_access = true)
 */
class AuthController extends Controller
{
    private const AREAS = [
        'erp' => ['guard' => 'web', 'home' => 'erp.dashboard', 'extra' => ['status' => 'active']],
        'portal' => ['guard' => 'client', 'home' => 'portal.dashboard', 'extra' => ['portal_access' => true, 'status' => 'active']],
    ];

    public function show(string $area): View
    {
        return view("$area.pages.login", ['boot' => $area === 'erp' ? Boot::erp() : Boot::portal()]);
    }

    public function login(Request $request, string $area): RedirectResponse
    {
        $cfg = self::AREAS[$area];
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip().'|'.$area;
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages(['email' => tr('محاولات كثيرة، حاول بعد دقيقة', 'Too many attempts — try again in a minute')]);
        }

        if ($area === 'erp') {
            $user = $this->attemptStaffLogin($credentials, $request->boolean('remember'));
            if (! $user) {
                RateLimiter::hit($throttleKey, 60);
                throw ValidationException::withMessages(['email' => tr('البريد أو كلمة المرور غير صحيحة', 'Invalid email or password')]);
            }
        } elseif (! Auth::guard($cfg['guard'])->attempt($credentials + $cfg['extra'], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages(['email' => tr('البريد أو كلمة المرور غير صحيحة', 'Invalid email or password')]);
        }
        RateLimiter::clear($throttleKey);

        $user ??= Auth::guard($cfg['guard'])->user();

        // Optional TOTP 2FA (staff): hold the login until the code is verified.
        if ($area === 'erp' && $user->two_factor_confirmed_at) {
            Auth::guard('web')->logout();
            $request->session()->put('pending_2fa_user', $user->id);
            $request->session()->put('pending_2fa_remember', $request->boolean('remember'));

            return redirect()->route('erp.2fa.challenge');
        }

        $request->session()->regenerate();
        $request->session()->put('auth_session_version_'.$cfg['guard'], (int) ($user->session_version ?? 1));
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        if ($area === 'erp') {
            if ($user->tenant_id && ($slug = \App\Models\Tenant::whereKey($user->tenant_id)->value('slug'))) {
                $request->session()->put('tenant_slug', $slug);
            }
            ActivityLog::create(['user_id' => $user->id, 'action' => 'login', 'label' => $user->email, 'ip' => $request->ip()]);
        } else {
            ActivityLog::create(['client_id' => $user->id, 'tenant_id' => $user->tenant_id,
                'action' => 'portal-login', 'subject_type' => 'clients', 'subject_id' => $user->id,
                'label' => $user->email, 'ip' => $request->ip()]);
        }

        return redirect()->intended(route($cfg['home']));
    }

    /**
     * Staff sign-in across tenants (Sprint 21): a newly approved customer
     * signs in on the main domain, where the resolved tenant is still the
     * default one — so the lookup must not be tenant-scoped. When the same
     * email exists in several tenants, the resolved tenant's account wins;
     * with no match in the resolved tenant and several elsewhere, sign-in
     * is refused (use your company subdomain) rather than guessing.
     */
    private function attemptStaffLogin(array $credentials, bool $remember): ?\App\Models\User
    {
        $candidates = \App\Models\User::withoutTenantScope()
            ->where('email', $credentials['email'])
            ->where('status', 'active')
            ->get();
        $contextTenantId = app(\App\Saas\TenantContext::class)->id();
        $user = $candidates->firstWhere('tenant_id', $contextTenantId)
            ?? ($candidates->count() === 1 ? $candidates->first() : null);

        if (! $user || ! \Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
            return null;
        }
        Auth::guard('web')->login($user, $remember);

        return $user;
    }

    public function logout(Request $request, string $area): RedirectResponse
    {
        Auth::guard(self::AREAS[$area]['guard'])->logout();
        $request->session()->forget(['auth_session_version_'.self::AREAS[$area]['guard'], 'impersonation', 'tenant_slug']);
        $request->session()->regenerateToken();

        return redirect()->route("$area.login");
    }
}
