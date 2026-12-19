<?php

namespace App\Saas;

/**
 * Sprint 23 — selectable public-site themes for every tenant account.
 *
 * Server-rendered CSS variables + a `theme-{slug}` body class; no JS is
 * needed for content. A tenant's primary_color (site panel) overrides
 * the theme's primary colour on top of the chosen theme.
 */
class SiteTheme
{
    public const THEMES = [
        'upc' => [
            'name_ar' => 'UPC المؤسسي', 'name_en' => 'UPC Corporate',
            'desc_ar' => 'كحلي وبرتقالي مثل موقع شركة UPC الحالي — مناسب للشركات.',
            'desc_en' => 'Navy & orange like the current UPC company site — built for companies.',
            'vars' => [
                '--site-primary' => '#0B1736', '--site-accent' => '#F7941D',
                '--site-bg' => '#F7F5F0', '--site-surface' => '#FFFFFF',
                '--site-text' => '#0B1736', '--site-muted' => '#5B6478',
                '--site-line' => '#E5E0D8', '--site-hero-text' => '#FFFFFF',
                '--site-radius' => '16px',
                '--site-heading-font' => 'system-ui, sans-serif',
            ],
            'hero' => 'linear-gradient(135deg,#0B1736,#16305E)',
        ],
        'eng-nour' => [
            'name_ar' => 'المهندس الأنيق', 'name_en' => 'Elegant Engineer',
            'desc_ar' => 'عاجي دافئ وذهبي بخط كلاسيكي مثل صفحة م. نور — مناسب للمهندسين والأفراد.',
            'desc_en' => 'Warm ivory & gold with classic headings like the Eng. Nour page — for engineers.',
            'vars' => [
                '--site-primary' => '#232A3B', '--site-accent' => '#C6A15B',
                '--site-bg' => '#FBF8F2', '--site-surface' => '#FFFFFF',
                '--site-text' => '#232A3B', '--site-muted' => '#7A7264',
                '--site-line' => '#EAE1D2', '--site-hero-text' => '#FBF8F2',
                '--site-radius' => '10px',
                '--site-heading-font' => 'Georgia, "Times New Roman", serif',
            ],
            'hero' => 'linear-gradient(150deg,#232A3B,#3A4157 70%,#57492E)',
        ],
        'modern' => [
            'name_ar' => 'مودرن فاتح', 'name_en' => 'Modern Light',
            'desc_ar' => 'فاتح ونظيف بلمسة فيروزية — مظهر عصري خفيف.',
            'desc_en' => 'Clean and light with a teal accent — a fresh modern look.',
            'vars' => [
                '--site-primary' => '#0F766E', '--site-accent' => '#14B8A6',
                '--site-bg' => '#F4FAF9', '--site-surface' => '#FFFFFF',
                '--site-text' => '#123332', '--site-muted' => '#5F7A77',
                '--site-line' => '#DCEBE8', '--site-hero-text' => '#FFFFFF',
                '--site-radius' => '20px',
                '--site-heading-font' => 'system-ui, sans-serif',
            ],
            'hero' => 'linear-gradient(135deg,#0F766E,#14B8A6)',
        ],
    ];

    public static function slugs(): array
    {
        return array_keys(self::THEMES);
    }

    /** Default theme by account/profile type: engineer → eng-nour, else upc. */
    public static function defaultFor(?string $accountType): string
    {
        return $accountType === 'engineer' ? 'eng-nour' : 'upc';
    }

    /** Valid theme slug, falling back to the account-type default. */
    public static function normalize(?string $theme, ?string $accountType = null): string
    {
        return isset(self::THEMES[$theme]) ? $theme : self::defaultFor($accountType);
    }

    public static function label(string $theme): string
    {
        $t = self::THEMES[self::normalize($theme)];

        return tr($t['name_ar'], $t['name_en']);
    }

    /** CSS variables for a theme, with optional tenant primary-colour override. */
    public static function vars(string $theme, ?string $primaryColor = null): array
    {
        $theme = self::normalize($theme);
        $vars = self::THEMES[$theme]['vars'];
        if ($primaryColor && preg_match('/^#[0-9a-fA-F]{3,8}$/', $primaryColor)) {
            $vars['--site-primary'] = $primaryColor;
        }
        $vars['--site-hero'] = self::THEMES[$theme]['hero'];

        return $vars;
    }

    /** Inline `:root{…}` style block content for the public pages. */
    public static function rootStyle(string $theme, ?string $primaryColor = null): string
    {
        $out = ':root{';
        foreach (self::vars($theme, $primaryColor) as $k => $v) {
            $out .= "$k:$v;";
        }

        return $out.'}';
    }

    /** Shared stylesheet for themed public pages (site + profile). */
    public static function css(string $theme, ?string $primaryColor = null): string
    {
        return self::rootStyle($theme, $primaryColor).<<<'CSS'
*{box-sizing:border-box}body{font-family:system-ui,sans-serif;background:var(--site-bg);color:var(--site-text);margin:0;line-height:1.7}
h1,h2,h3{font-family:var(--site-heading-font);line-height:1.3}
.hero{background:var(--site-hero);color:var(--site-hero-text);padding:64px 24px 56px;text-align:center}
.hero .logo{max-height:84px;max-width:240px;object-fit:contain}
.hero img.avatar{width:128px;height:128px;border-radius:50%;object-fit:cover;border:4px solid var(--site-accent);background:#fff}
.hero h1{margin:14px 0 4px;font-size:2.1rem}.hero .headline{color:var(--site-accent);font-weight:700;font-size:1.1rem}
.hero .meta{opacity:.85}
main{max-width:980px;margin-inline:auto;padding:28px 20px 56px}
section.card{background:var(--site-surface);border:1px solid var(--site-line);border-radius:var(--site-radius);padding:24px;margin-bottom:18px}
section.card>h2{margin-top:0;color:var(--site-primary);border-bottom:3px solid var(--site-accent);display:inline-block;padding-bottom:4px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px}
.tile{border:1px solid var(--site-line);border-radius:var(--site-radius);padding:18px;background:var(--site-surface)}
.tile h3{margin:0 0 6px;color:var(--site-primary)}
.price{font-weight:800;color:var(--site-accent);font-size:1.15rem}
.chip{display:inline-block;background:var(--site-bg);border:1px solid var(--site-line);border-radius:999px;padding:4px 14px;margin:3px}
a.btn{display:inline-block;background:var(--site-accent);color:var(--site-primary);font-weight:800;border-radius:999px;padding:10px 26px;text-decoration:none;margin:4px}
a.btn.ghost{background:transparent;color:var(--site-hero-text);border:2px solid var(--site-accent)}
.item{border-inline-start:3px solid var(--site-accent);padding-inline-start:14px;margin-bottom:14px}
.muted{color:var(--site-muted)}footer{text-align:center;color:var(--site-muted);padding:24px;font-size:.9rem}
footer a{color:var(--site-primary)}
CSS;
    }
}
