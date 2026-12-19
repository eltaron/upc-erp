<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Optional TOTP 2FA for staff/platform admins (off by default, Sprint 7). */
class TwoFactorController extends Controller
{
    public function setup(Request $request): View
    {
        $user = $request->user();
        if (! $user->two_factor_secret) {
            $user->forceFill(['two_factor_secret' => Totp::generateSecret()])->save();
        }

        return view('auth.two-factor-setup', [
            'user' => $user,
            'secret' => $user->two_factor_secret,
            'otpauth' => Totp::otpauthUrl($user->two_factor_secret, $user->email, config('app.name', 'UPC ERP')),
            'enabled' => (bool) $user->two_factor_confirmed_at,
            'recoveryCodes' => session('recovery_codes'),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string', 'password' => 'required|string']);
        $user = $request->user();
        if (! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => ['Incorrect password']]);
        }
        if (! Totp::verify((string) $user->two_factor_secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => ['Invalid authentication code']]);
        }
        $codes = collect(range(1, 8))->map(fn () => Str::upper(Str::random(4).'-'.Str::random(4)))->all();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes),
        ])->save();
        ActivityLog::create(['user_id' => $user->id, 'action' => '2fa-enable', 'label' => $user->email, 'ip' => $request->ip()]);

        return back()->with('recovery_codes', $codes)->with('status', 'Two-factor authentication enabled');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => 'required|string']);
        $user = $request->user();
        if (! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => ['Incorrect password']]);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null])->save();
        ActivityLog::create(['user_id' => $user->id, 'action' => '2fa-disable', 'label' => $user->email, 'ip' => $request->ip()]);

        return back()->with('status', 'Two-factor authentication disabled');
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('pending_2fa_user')) {
            return redirect()->route('erp.login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string']);
        $userId = $request->session()->get('pending_2fa_user');
        abort_unless($userId, 403);
        $user = User::findOrFail($userId);
        $code = trim((string) $request->input('code'));
        $ok = Totp::verify((string) $user->two_factor_secret, $code);
        if (! $ok) {
            foreach ((array) $user->two_factor_recovery_codes as $i => $hash) {
                if (Hash::check(Str::upper($code), $hash)) {
                    $codes = $user->two_factor_recovery_codes;
                    unset($codes[$i]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    $ok = true;
                    break;
                }
            }
        }
        if (! $ok) {
            throw ValidationException::withMessages(['code' => ['Invalid authentication code']]);
        }
        $request->session()->forget('pending_2fa_user');
        Auth::guard('web')->login($user, (bool) $request->session()->pull('pending_2fa_remember'));
        $request->session()->regenerate();
        $request->session()->put('auth_session_version_web', (int) ($user->session_version ?? 1));
        if ($user->tenant_id && ($slug = \App\Models\Tenant::whereKey($user->tenant_id)->value('slug'))) {
            $request->session()->put('tenant_slug', $slug);
        }
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        ActivityLog::create(['user_id' => $user->id, 'action' => 'login-2fa', 'label' => $user->email, 'ip' => $request->ip()]);

        return redirect()->intended(route('erp.dashboard'));
    }
}
