<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Equipment;
use App\Models\Partner;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TrackRecord;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/** Website content from the brochure (settings, portfolio, services, partners, certificates, track record, fleet). */
class SiteContentSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        $site = $this->data('site');
        $s = $site['settings'];

        // Settings are grouped by purpose so the CMS edits one group per form
        $groups = [
            'general' => Arr::only($s, ['name', 'short', 'tagline', 'about', 'vision', 'mission', 'founded']),
            'contact' => Arr::only($s, ['phone', 'whatsapp', 'email', 'email2', 'website', 'address', 'shortAddress', 'crNumber', 'chamberNo', 'license', 'mapEmbed']),
            'social' => $s['social'] ?? [],
            'seo' => $s['seo'] ?? [],
            'hero' => $s['hero'] ?? [],
            'stats' => $s['stats'] ?? [],
            'marquee' => $s['marquee'] ?? [],
            'badges' => $s['badges'] ?? [],
            'values' => $site['values'],
            'why_us' => $site['whyUs'],
            'timeline' => $site['timeline'],
            'solar' => $site['solar'],
            'gallery' => $site['gallery'],
            'company' => $this->data('erp')['company'],
        ];
        foreach ($groups as $key => $value) {
            Setting::write($key, $value);
        }

        foreach ($site['categories'] as $i => $c) {
            $cat = Category::updateOrCreate(['slug' => $c['id']], ['name' => $c['label'], 'sort' => $i]);
            $this->remember('category', $c['id'], $cat->id);
        }

        foreach ($site['projects'] as $i => $p) {
            $project = PortfolioProject::updateOrCreate(['slug' => $p['id']], [
                'category_id' => $this->idOf('category', $p['category'] ?? null),
                'title' => $p['title'],
                'location' => $this->bi($p['location'] ?? null),
                'client' => $this->bi($p['client'] ?? null),
                'scope' => $this->bi($p['scope'] ?? null),
                'description' => $this->bi($p['desc'] ?? null),
                'status' => $p['status'] ?? null,
                'year' => $p['year'] ?? null,
                'cover' => $p['cover'] ?? null,
                'featured' => (bool) ($p['featured'] ?? false),
                'published' => true,
                'sort' => $i,
            ]);
            if (isset($p['mep'])) {   // MEP page + MEP profile data (shared source, see mep:export)
                $project->meta = array_merge((array) ($project->meta ?? []), ['mep' => $p['mep']]);
                $project->save();
            }
            $project->images()->delete();
            foreach (array_values($p['images'] ?? []) as $k => $path) {
                $project->images()->create(['path' => $path, 'sort' => $k]);
            }
            $this->remember('portfolio', $p['id'], $project->id);
        }

        foreach ($site['services'] as $i => $v) {
            Service::updateOrCreate(['slug' => $v['id']], [
                'icon' => $v['icon'], 'title' => $v['title'], 'text' => $v['text'], 'items' => $v['items'] ?? null, 'image' => $v['image'] ?? null, 'sort' => $i,
            ]);
        }

        Partner::query()->delete();
        foreach ($site['partners'] as $i => $p) {
            Partner::create(['name' => $p['name'], 'logo' => $p['logo'], 'sort' => $i]);
        }

        foreach ($site['certificates'] as $i => $c) {
            Certificate::updateOrCreate(['slug' => $c['id']], [
                'title' => $c['title'], 'code' => $c['code'], 'issuer' => $this->bi($c['issuer'] ?? null), 'image' => $c['image'], 'sort' => $i,
            ]);
        }

        TrackRecord::query()->delete();
        foreach ($site['records'] as $i => $r) {
            TrackRecord::create([
                'type' => $r['type'], 'project' => $r['project'], 'client' => is_array($r['client']) ? ($r['client']['en'] ?? '') : $r['client'],
                'location' => $this->bi($r['location'] ?? null), 'scope' => $this->bi($r['scope'] ?? null),
                'year' => $r['year'] ?? null, 'progress' => $r['progress'] ?? null, 'sort' => $i,
            ]);
        }

        // One fleet table: brochure list (public) enriched with the ERP tracking fields
        $fleet = collect($this->data('erp')['fleet'])->keyBy(fn ($f) => $f['name']['en']);
        foreach ($site['equipment'] as $i => $e) {
            $f = $fleet->get($e['name']['en'], []);
            Equipment::updateOrCreate(['code' => 'EQ-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)], [
                'name' => $e['name'], 'icon' => $e['icon'], 'qty_label' => $e['qty'],
                'qty' => is_numeric($e['qty']) ? (int) $e['qty'] : 1,
                'available' => $f['available'] ?? 0, 'location' => $f['location'] ?? null, 'ownership' => $f['ownership'] ?? 'owned',
                'next_service' => $f['nextService'] ?? null, 'status' => $f['status'] ?? 'available',
                'show_on_website' => true, 'sort' => $i,
            ]);
        }
    }
}
