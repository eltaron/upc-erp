<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One set of URLs for both languages. The locale comes from ?lang=xx (persisted),
 * then the session, then the `upc_lang` cookie, then config('app.locale').
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('upc.locales'));
        $locale = $request->query('lang');

        if ($locale && in_array($locale, $supported, true)) {
            $request->session()->put('locale', $locale);
        } else {
            $locale = $request->session()->get('locale', $request->cookie('upc_lang'));
        }

        if (! in_array($locale, $supported, true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);

        $response = $next($request);

        return method_exists($response, 'withCookie')
            ? $response->withCookie(cookie()->forever('upc_lang', $locale))
            : $response;
    }
}
