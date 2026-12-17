<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\Boot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if (! Auth::guard($cfg['guard'])->attempt($credentials + $cfg['extra'], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => tr('البريد أو كلمة المرور غير صحيحة', 'Invalid email or password')]);
        }

        $request->session()->regenerate();
        $user = Auth::guard($cfg['guard'])->user();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        if ($area === 'erp') {
            ActivityLog::create(['user_id' => $user->id, 'action' => 'login', 'label' => $user->email, 'ip' => $request->ip()]);
        }

        return redirect()->intended(route($cfg['home']));
    }

    public function logout(Request $request, string $area): RedirectResponse
    {
        Auth::guard(self::AREAS[$area]['guard'])->logout();
        $request->session()->regenerateToken();

        return redirect()->route("$area.login");
    }
}
