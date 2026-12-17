<?php

/*
|--------------------------------------------------------------------------
| Global view helpers (autoloaded via composer "files").
| They mirror the front-end helpers (U.tr, U.t, U.titleLines) so markup can be
| ported 1:1 and ONE view serves both languages.
|--------------------------------------------------------------------------
*/

use App\Models\Setting;
use Illuminate\Support\HtmlString;

if (! function_exists('tr')) {
    /** Inline bilingual string: tr('عربي', 'English') */
    function tr(string $ar, string $en): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}

if (! function_exists('loc')) {
    /** Pick the current-locale value from a {ar,en} array (or return a plain value as-is). */
    function loc(mixed $value, ?string $locale = null): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $locale ??= app()->getLocale();

        return $value[$locale] ?? $value['ar'] ?? $value['en'] ?? reset($value);
    }
}

if (! function_exists('is_rtl')) {
    function is_rtl(): bool
    {
        return in_array(app()->getLocale(), config('upc.rtl_locales', ['ar']), true);
    }
}

if (! function_exists('setting')) {
    /** setting('contact.phone') — localized automatically when the value is {ar,en}. */
    function setting(string $path, mixed $default = null, bool $localize = true): mixed
    {
        $value = Setting::read($path, $default);

        return $localize ? loc($value) : $value;
    }
}

if (! function_exists('title_lines')) {
    /**
     * "line 1\nline *gold* 2" → animated reveal lines with an accent word
     * (same contract as the front-end U.titleLines and the design system).
     */
    function title_lines(?string $text): HtmlString
    {
        $html = collect(preg_split("/\r?\n/", (string) $text))
            ->map(fn ($line) => '<span class="reveal-line"><span>'.accent($line).'</span></span>')
            ->implode('');

        return new HtmlString($html);
    }
}

if (! function_exists('accent')) {
    /** Escape text and turn *word* into the orange accent span. */
    function accent(?string $text): HtmlString
    {
        return new HtmlString(preg_replace('/\*(.+?)\*/u', '<span class="accent-word">$1</span>', e((string) $text)));
    }
}

if (! function_exists('media')) {
    /** Public URL for a stored path: "assets/…" (bundled) or "uploads/…" (storage disk) or absolute URL. */
    function media(?string $path): string
    {
        if (! $path) {
            return '';
        }
        if (preg_match('#^(https?:|data:|/)#', $path)) {
            return $path;
        }

        return str_starts_with($path, 'uploads/') ? asset('storage/'.$path) : asset($path);
    }
}

if (! function_exists('asset_v')) {
    /** Cache-busting asset URL (file mtime). */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $amount, ?string $currency = null): string
    {
        $currency ??= config('upc.currency', 'SAR');

        return number_format((float) $amount, 0).' '.(app()->getLocale() === 'ar' ? 'ر.س' : $currency);
    }
}
