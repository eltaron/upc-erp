<?php

namespace App\Http\Controllers;

use App\Models\PortfolioProject;
use Illuminate\Http\Response;

/** robots.txt + sitemap.xml (stateless, see routes/seo.php) */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /erp', 'Disallow: /portal', 'Disallow: /site-api', 'Disallow: /lang', 'Allow: /', '',
                // answer engines are welcome to read the public site (AEO)
                'User-agent: GPTBot', 'User-agent: OAI-SearchBot', 'User-agent: ChatGPT-User', 'User-agent: ClaudeBot', 'User-agent: Claude-SearchBot', 'User-agent: PerplexityBot', 'User-agent: Google-Extended', 'User-agent: Applebot-Extended',
                'Disallow: /erp', 'Disallow: /portal', 'Disallow: /site-api', 'Allow: /', '',
                'Sitemap: '.route('seo.sitemap'), '# AI summary: '.route('seo.llms')]
            : ['User-agent: *', 'Disallow: /'];   // never index local/staging

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /** llms.txt — plain-language company summary for AI answer engines (https://llmstxt.org) */
    public function llms(): Response
    {
        $g = \App\Models\Setting::read('general') ?? [];
        $c = \App\Models\Setting::read('contact') ?? [];
        $en = fn ($v) => is_array($v) ? ($v['en'] ?? reset($v)) : $v;
        $ar = fn ($v) => is_array($v) ? ($v['ar'] ?? reset($v)) : $v;
        $projects = PortfolioProject::published()->with('category')->get();

        $out = ['# '.$en($g['name'] ?? 'Ultra Progress Contracting').' (UPC) — '.$ar($g['name'] ?? ''), ''];
        $out[] = '> '.$en($g['tagline'] ?? '').'. Saudi contracting company based in Al Khobar, Eastern Province, delivering general contracting, MEP (mechanical, electrical & plumbing) and solar energy projects across Saudi Arabia.';
        $out[] = '';
        $out[] = $en($g['about'] ?? '');
        $out[] = '';
        $out[] = '## Key facts';
        $out[] = '- Headquarters: '.$en($c['address'] ?? 'Al Khobar, Saudi Arabia');
        $out[] = '- Phone / WhatsApp: '.($c['phone'] ?? '').' | Email: '.($c['email'] ?? '');
        $out[] = '- Commercial Registration (CR): '.($c['crNumber'] ?? '');
        $out[] = '- General Manager: Eng. Nour El-Den Ghanem Yousef — project manager (PMP, RMP), engineering arbitrator & expert, SCE consultant ('.route('profiles.nour').')';
        $out[] = '- Services: general contracting & structural works; MEP — HVAC (VRF/DX/chilled water), electrical & power distribution, plumbing, firefighting, low current, external lighting, smart home; solar PV; operation & maintenance.';
        $out[] = '- Languages: Arabic, English';
        $out[] = '';
        $out[] = '## Pages';
        foreach ([['site.home', 'Home'], ['site.about', 'About the company'], ['site.services', 'Services'], ['site.mep', 'MEP contracting (disciplines, process, MEP projects, FAQ)'], ['site.projects', 'All projects'], ['site.credentials', 'Credentials, ISO certificates & equipment'], ['site.clients', 'Clients & partners'], ['site.contact', 'Contact & quotation request'], ['profiles.nour', 'Eng. Nour El-Den Ghanem Yousef — General Manager profile']] as [$r, $label]) {
            $out[] = '- ['.$label.']('.route($r).')';
        }
        $out[] = '';
        $out[] = '## Projects ('.$projects->count().')';
        foreach ($projects as $p) {
            $line = '- ['.$en($p->getRawOriginal('title') ? json_decode($p->getRawOriginal('title'), true) : $p->title).']('.route('site.project', $p->slug).')';
            $meta = array_filter([$en(json_decode((string) $p->getRawOriginal('location'), true)), $en(json_decode((string) $p->getRawOriginal('scope'), true)), $p->status === 'completed' ? 'completed' : ($p->status ? 'in progress' : null), $p->year]);
            $out[] = $line.($meta ? ': '.implode(' · ', $meta) : '');
        }

        return response(implode("
", $out)."
", 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function sitemap(): Response
    {
        $urls = collect(['site.home' => 1.0, 'saas.packages.index' => .9, 'saas.signup' => .8, 'site.company' => .8, 'site.about' => .8, 'site.services' => .9, 'site.mep' => .9, 'site.projects' => .9, 'site.credentials' => .7, 'site.clients' => .6, 'site.contact' => .7])
            ->map(fn ($priority, $route) => ['loc' => route($route), 'priority' => $priority, 'lastmod' => null]);

        PortfolioProject::published()->get(['slug', 'updated_at'])->each(function ($p) use ($urls) {
            $urls->push(['loc' => route('site.project', $p->slug), 'priority' => .6, 'lastmod' => $p->updated_at?->toAtomString()]);
        });
        $urls->push(['loc' => route('profiles.nour'), 'priority' => .5, 'lastmod' => null]);
        // Sprint 21: the four account package pages
        if (\Illuminate\Support\Facades\Schema::hasTable('plans')) {
            \App\Models\Plan::accountPackages()->get()->each(fn ($plan) => $urls->push(
                ['loc' => route('saas.packages.show', $plan->slug), 'priority' => .8, 'lastmod' => $plan->updated_at?->toAtomString()]));
        }

        // Sprint 23: published tenant public sites
        if (\Illuminate\Support\Facades\Schema::hasColumn('tenants', 'site_published')) {
            \App\Models\Tenant::where('status', '!=', 'suspended')->where('site_published', true)
                ->get(['slug', 'updated_at'])->each(fn ($t) => $urls->push(
                    ['loc' => route('site.tenant', $t->slug), 'priority' => .6, 'lastmod' => $t->updated_at?->toAtomString()]));
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '').'<priority>'.$u['priority'].'</priority>';
            foreach (array_keys(config('upc.locales')) as $lang) {
                $xml .= '<xhtml:link rel="alternate" hreflang="'.$lang.'" href="'.e($u['loc'].'?lang='.$lang).'"/>';
            }
            $xml .= "</url>\n";
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
