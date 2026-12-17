<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Platform Admin area: platform team only, never tenant staff. */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        abort_unless($user && $user->isPlatformAdmin(), 403, 'Platform administrators only.');

        return $next($request);
    }
}
