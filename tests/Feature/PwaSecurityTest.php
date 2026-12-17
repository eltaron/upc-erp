<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaSecurityTest extends TestCase
{
    public function test_manifest_is_installable(): void
    {
        $m = $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->json();
        $this->assertSame('standalone', $m['display']);
        $this->assertSame('/', $m['scope']);
        $this->assertContains('512x512', array_column($m['icons'], 'sizes'));
        $this->assertContains('maskable', array_column($m['icons'], 'purpose'));
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(public_path(parse_url($icon['src'], PHP_URL_PATH)));
        }
    }

    public function test_service_worker_is_versioned_and_never_caches_private_areas(): void
    {
        $res = $this->get('/sw.js')->assertOk();
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertNull($res->headers->get('Set-Cookie'));                    // stateless endpoint
        $js = $res->getContent();
        $this->assertMatchesRegularExpression("/const VERSION = '[a-f0-9]{12}'/", $js);
        $this->assertStringNotContainsString('__PRECACHE__', $js);
        foreach (['^erp(\\/|$)', '^portal(\\/|$)', '^site-api\\/', '^lang\\/'] as $private) {
            $this->assertStringContainsString($private, $js);
        }
        preg_match('/PRECACHE_URLS = (\[.*?\]);/s', $js, $m);
        $this->assertNotEmpty(json_decode($m[1]));
        $this->assertEmpty(preg_grep('#/(erp|portal)(/|$)#', json_decode($m[1])));
        $this->get('/offline')->assertOk()->assertSee('Offline');
    }

    public function test_private_areas_are_no_store_and_hardened(): void
    {
        $this->actingAs($this->staff());
        $page = $this->get('/erp/invoices');
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $page->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $this->api('GET', '/erp/api/invoices')->headers->get('Cache-Control'));

        $public = $this->get('/about');
        $this->assertStringNotContainsString('no-store', (string) $public->headers->get('Cache-Control'));
        $public->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_demo_logins_hidden_in_production(): void
    {
        $this->get('/erp/login')->assertDontSee('data-demo', false);
        $this->get('/portal/login')->assertDontSee('data-demo', false);
        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/erp/login')->assertDontSee('data-demo', false);
        $this->get('/portal/login')->assertDontSee('data-demo', false);
    }
}
