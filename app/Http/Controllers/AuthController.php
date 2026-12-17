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

        if (! Auth::guard($cfg['guard'])->attempt($credentials + $cfg['extra'], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages(['email' => tr('البريد أو كلمة المرور غير صحيحة', 'Invalid email or password')]);
        }
        RateLimiter::clear($throttleKey);

        $user = Auth::guard($cfg['guard'])->user();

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
            ActivityLog::create(['user_id' => $user->id, 'action' => 'login', 'label' => $user->email, 'ip' => $request->ip()]);
        } else {
            ActivityLog::create(['client_id' => $user->id, 'tenant_id' => $user->tenant_id,
                'action' => 'portal-login', 'subject_type' => 'clients', 'subject_id' => $user->id,
                'label' => $user->email, 'ip' => $request->ip()]);
        }

        return redirect()->intended(route($cfg['home']));
    }

    public function logout(Request $request, string $area): RedirectResponse
    {
        Auth::guard(self::AREAS[$area]['guard'])->logout();
        $request->session()->forget(['auth_session_version_'.self::AREAS[$area]['guard'], 'impersonation']);
        $request->session()->regenerateToken();

        return redirect()->route("$area.login");
    }
}
