<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Inquiry;
use App\Models\PortfolioProject;
use Tests\TestCase;

class SiteTest extends TestCase
{
    public function test_public_pages_render_with_boot_data(): void
    {
        // Sprint 21: `/` is the UPC-SaaS landing; the UPC company site
        // (old home at /company) keeps its boot-data pages.
        $this->get('/')->assertOk()->assertSee('UPC-SaaS');
        foreach (['/company', '/about', '/services', '/mep', '/projects', '/credentials', '/clients', '/contact', '/eng-nour'] as $url) {
            $this->get($url)->assertOk()->assertSee('window.UPC_BOOT', false)->assertSee('manifest.webmanifest', false);
        }
    }

    public function test_seo_meta_structured_data_and_llms_txt(): void
    {
        // Sprint 21 landing SEO (product), company SEO lives on /company now.
        $home = $this->get('/')->assertOk();
        $home->assertSee('<link rel="canonical"', false)
            ->assertSee('twitter:card', false)->assertSee('"@type":"SoftwareApplication"', false)
            ->assertSee('UPC-SaaS');
        $this->get('/company')->assertOk()
            ->assertSee('og:image" content="'.asset('assets/img/og/company.jpg'), false)
            ->assertSee('"@type":"GeneralContractor"', false);

        $this->get('/mep')->assertOk()->assertSee('"@type":"FAQPage"', false)->assertSee('og/mep.jpg', false)->assertSee('<details class="faq-item"', false);
        $this->get('/projects/ajdan-island')->assertOk()->assertSee('"@type":"CreativeWork"', false)->assertSee('og:type" content="article"', false);
        $this->get('/eng-nour')->assertOk()->assertSee('"@type":"Person"', false);

        // every JSON-LD block on the page must be valid JSON
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/mep')->getContent(), $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $json) {
            $this->assertIsArray(json_decode($json, true, flags: JSON_THROW_ON_ERROR));
        }

        $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')->assertSee('## Projects')->assertSee(route('site.mep'));
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('site.mep'));
    }

    public function test_project_page_by_slug_and_unknown_slug_404(): void
    {
        $this->get('/projects/ajdan-island')->assertOk()->assertSee('"id":"ajdan-island"', false);
        $this->get('/projects/no-such-project')->assertNotFound();

        PortfolioProject::where('slug', 'chevron')->update(['published' => false]);
        $this->get('/projects/chevron')->assertNotFound();
    }

    public function test_legacy_html_links_redirect_to_clean_urls(): void
    {
        $this->get('/about.html')->assertRedirect('/about');
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/project.html?id=ajdan-island')->assertRedirect('/projects/ajdan-island');
        $this->get('/nothing.html')->assertNotFound();
    }

    public function test_language_switch_persists_in_session(): void
    {
        $this->get('/lang/en')->assertRedirect();
        $this->get('/about')->assertSee('<html lang="en" dir="ltr"', false);
        $this->get('/about?lang=ar')->assertSee('<html lang="ar" dir="rtl"', false);
    }

    public function test_contact_form_creates_inquiry_and_alerts_staff(): void
    {
        $this->api('POST', '/site-api/inquiries', ['name' => 'X'])->assertStatus(422)->assertJsonValidationErrors(['message', 'phone']);

        $this->api('POST', '/site-api/inquiries', ['name' => 'Test Client', 'phone' => '+966 50 000 0000', 'message' => 'Need MEP quotation'])
            ->assertCreated()->assertJsonPath('status', 'new');

        $this->assertDatabaseHas('inquiries', ['name' => 'Test Client', 'source' => 'website']);
        $this->assertSame(2, AppNotification::where('link', 'inquiries')->count());
        $this->assertSame(1, Inquiry::count());
    }

    public function test_seo_endpoints(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/projects/ajdan-island', false)->assertSee('hreflang="en"', false);
    }

    public function test_branded_error_page(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee('UPC')->assertSee('class="arch"', false);
    }
}
