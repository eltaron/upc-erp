<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session revocation + impersonation expiry (Sprint 7).
 * If the account's session_version changed (password change / access revoked)
 * or the account was deactivated, existing sessions are signed out.
 * Impersonation markers expire after 30 minutes.
 */
class SessionSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['web', 'client'] as $guard) {
            $user = Auth::guard($guard)->user();
            if (! $user) {
                continue;
            }
            $key = 'auth_session_version_'.$guard;
            $version = (int) ($user->session_version ?? 1);
            if (! $request->session()->has($key)) {
                $request->session()->put($key, $version);
            }
            $revoked = (int) $request->session()->get($key) !== $version
                || ($user->status ?? 'active') !== 'active'
                || ($guard === 'client' && ! $user->portal_access);
            if ($revoked) {
                Auth::guard($guard)->logout();
                $request->session()->forget([$key, 'impersonation']);
            }
        }

        $marker = $request->session()->get('impersonation');
        if ($marker && ($marker['expires_at'] ?? 0) < now()->timestamp) {
            Auth::guard('client')->logout();
            $request->session()->forget(['impersonation', 'auth_session_version_client']);
        }

        return $next($request);
    }
}
