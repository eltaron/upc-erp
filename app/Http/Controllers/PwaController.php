<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Progressive Web App endpoints (no session / no cookies — see routes/pwa.php):
 *   /manifest.webmanifest   install metadata
 *   /sw.js                  service worker (version = hash of the precached files → auto-update on deploy)
 *   /offline                fallback page shown when the network is unavailable
 */
class PwaController extends Controller
{
    /** App shell precached on install (paths relative to public/) */
    private const SHELL = [
        'assets/css/fonts.css', 'assets/css/style.css', 'assets/css/pages.css', 'assets/css/app.css',
        'assets/js/core.js', 'assets/js/main.js', 'assets/js/site-ui.js', 'assets/js/pages.js', 'assets/js/app.js', 'assets/js/pwa.js', 'assets/js/offline-queue.js',
        'vendor/bootstrap/bootstrap.rtl.min.css', 'vendor/bootstrap/bootstrap.min.css', 'vendor/bootstrap/bootstrap.bundle.min.js',
        'vendor/fontawesome/css/all.min.css', 'vendor/fontawesome/webfonts/fa-solid-900.woff2', 'vendor/fontawesome/webfonts/fa-regular-400.woff2', 'vendor/fontawesome/webfonts/fa-brands-400.woff2',
        'vendor/gsap/gsap.min.js', 'vendor/gsap/ScrollTrigger.min.js', 'vendor/lenis/lenis.min.js', 'vendor/lenis/lenis.css',
        'vendor/sweetalert2/sweetalert2.all.min.js', 'vendor/glightbox/glightbox.min.js', 'vendor/glightbox/glightbox.min.css', 'vendor/sortable/Sortable.min.js',
        'assets/img/brand/logo-light.png', 'assets/img/brand/logo-dark.png', 'assets/img/brand/pattern.svg', 'assets/img/brand/pattern-light.svg',
        'assets/img/pwa/icon-192.png', 'assets/img/pwa/maskable-192.png',
    ];

    public function manifest(): JsonResponse
    {
        $base = $this->base();
        $icon = fn (string $file, string $size, string $purpose = 'any') => ['src' => asset("assets/img/pwa/$file"), 'sizes' => $size, 'type' => 'image/png', 'purpose' => $purpose];

        return response()->json([
            'id' => $base,
            'name' => 'UPC — '.(setting('general.name', 'Ultra Progress Contracting', false)['en'] ?? 'Ultra Progress Contracting'),
            'short_name' => 'UPC',
            'description' => 'شركة الترا بروجرس للمقاولات — مقاولات عامة وأعمال MEP وطاقة شمسية · Ultra Progress Contracting — General Contracting, MEP & Solar',
            'lang' => 'ar',
            'dir' => 'rtl',
            'start_url' => $base.'?source=pwa',
            'scope' => $base,
            'display' => 'standalone',
            'display_override' => ['window-controls-overlay', 'standalone'],
            'orientation' => 'any',
            'theme_color' => '#0B1736',
            'background_color' => '#F9F8F6',
            'categories' => ['business', 'productivity'],
            'icons' => [
                $icon('icon-192.png', '192x192'), $icon('icon-512.png', '512x512'),
                $icon('maskable-192.png', '192x192', 'maskable'), $icon('maskable-512.png', '512x512', 'maskable'),
            ],
            'shortcuts' => [
                ['name' => 'مشاريعنا · Projects', 'url' => $base.'projects', 'icons' => [$icon('shortcut-96.png', '96x96')]],
                ['name' => 'تواصل معنا · Contact', 'url' => $base.'contact', 'icons' => [$icon('shortcut-96.png', '96x96')]],
                ['name' => 'بوابة العملاء · Client portal', 'url' => $base.'portal', 'icons' => [$icon('shortcut-96.png', '96x96')]],
                ['name' => 'عملي · My work (offline)', 'url' => $base.'erp/my-work', 'icons' => [$icon('shortcut-96.png', '96x96')]],
                ['name' => 'نظام ERP · Staff ERP', 'url' => $base.'erp', 'icons' => [$icon('shortcut-96.png', '96x96')]],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function serviceWorker(): Response
    {
        $template = resource_path('pwa/sw.js');
        $files = array_filter(self::SHELL, fn ($p) => is_file(public_path($p)));

        // Version changes whenever any shell file, the offline view or the SW template changes
        $version = Cache::remember('upc.sw.version.'.$this->fingerprint($files, $template), 3600, fn () => substr(sha1(
            implode('|', array_map(fn ($p) => $p.':'.filemtime(public_path($p)).':'.filesize(public_path($p)), $files))
            .filemtime($template).filemtime(resource_path('views/pwa/offline.blade.php')).config('app.version', '1')
        ), 0, 12));

        $urls = array_merge([$this->base().'offline'], array_map(fn ($p) => asset($p), $files));

        $js = strtr(file_get_contents($template), [
            '__VERSION__' => $version,
            '__BASE__' => $this->base(),
            '__PRECACHE__' => json_encode(array_values($urls), JSON_UNESCAPED_SLASHES),
        ]);

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Service-Worker-Allowed' => $this->base(),
        ]);
    }

    public function offline(): View
    {
        return view('pwa.offline');
    }

    /** "/" or "/subfolder/" — works when the app is deployed under a sub-path */
    private function base(): string
    {
        return rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/').'/';
    }

    private function fingerprint(array $files, string $template): string
    {
        return md5(implode('', array_map(fn ($p) => filemtime(public_path($p)), $files)).filemtime($template));
    }
}
