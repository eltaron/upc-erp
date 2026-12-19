<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hardening headers for every web response, and `no-store` for private areas
 * (ERP, client portal, their APIs) so neither the browser HTTP cache nor the
 * service worker ever keeps staff/client data on the device.
 */
class SecurityHeaders
{
    private const PRIVATE = ['erp', 'erp/*', 'portal', 'portal/*', 'platform', 'platform/*', 'site-api/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        $h->set('Content-Security-Policy', "frame-ancestors 'self'; object-src 'none'; base-uri 'self'");

        if (app()->isProduction() && $request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->is(...self::PRIVATE)) {
            $h->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $h->set('Pragma', 'no-cache');
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
