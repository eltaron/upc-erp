<?php

namespace App\Erp;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * The UI keeps website/company settings as a few objects
 * (settings, values, whyUs, timeline, solar, gallery, company).
 * In the database they are grouped rows of the `settings` table.
 */
class SettingsBridge
{
    /** UI `settings` object keys → settings group */
    private const SETTINGS_GROUPS = [
        'general' => ['name', 'short', 'tagline', 'about', 'vision', 'mission', 'founded'],
        'contact' => ['phone', 'whatsapp', 'email', 'email2', 'website', 'address', 'shortAddress', 'crNumber', 'chamberNo', 'license', 'mapEmbed'],
    ];

    /** UI key → whole settings group */
    private const DIRECT = ['social' => 'social', 'seo' => 'seo', 'hero' => 'hero', 'stats' => 'stats', 'marquee' => 'marquee', 'badges' => 'badges'];

    private const TOP = ['values' => 'values', 'whyUs' => 'why_us', 'timeline' => 'timeline', 'solar' => 'solar', 'gallery' => 'gallery', 'company' => 'company'];

    public static function get(string $key): mixed
    {
        $all = Setting::allCached();
        if ($key !== 'settings') {
            return $all[self::TOP[$key]] ?? null;
        }
        $out = [];
        foreach (self::SETTINGS_GROUPS as $group => $keys) {
            $out += Arr::only($all[$group] ?? [], $keys);
        }
        foreach (self::DIRECT as $ui => $group) {
            $out[$ui] = $all[$group] ?? null;
        }

        // keys added later from the CMS that have no group yet
        return $out + ($all['settings_extra'] ?? []);
    }

    public static function put(string $key, mixed $value): mixed
    {
        if (! is_array($value) || strlen((string) json_encode($value)) > 262144 || self::depth($value) > 6) {
            throw ValidationException::withMessages(['value' => ['Settings must be a bounded object']]);
        }
        if ($key === 'company') {
            $allowed = ['vatRate','currency','vatNo','invoicePrefix','bank','iban','workingHours','weekend','fiscalYearStart','name','short','tagline','phone','email','address','crNumber'];
            $bad = array_diff(array_keys($value), $allowed);
            if ($bad) {
                throw ValidationException::withMessages(['value' => ['Unknown company settings: '.implode(', ', $bad)]]);
            }
            foreach ($value as $v) {
                if (! is_scalar($v) && $v !== null) {
                    throw ValidationException::withMessages(['value' => ['Company settings must be scalar values']]);
                }
            }
        }
        if ($key !== 'settings') {
            Setting::write(self::TOP[$key], $value);

            return $value;
        }
        $value = (array) $value;
        foreach (self::SETTINGS_GROUPS as $group => $keys) {
            Setting::write($group, Arr::only($value, $keys));
        }
        foreach (self::DIRECT as $ui => $group) {
            if (array_key_exists($ui, $value)) {
                Setting::write($group, $value[$ui]);
            }
        }
        $known = array_merge(array_merge(...array_values(self::SETTINGS_GROUPS)), array_keys(self::DIRECT));
        $extra = Arr::except($value, $known);
        foreach (array_keys($extra) as $k) {
            if (! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', (string) $k)
                || in_array(strtolower((string) $k), ['password','token','secret','apikey'], true)) {
                throw ValidationException::withMessages(['value' => ['Invalid settings key: '.$k]]);
            }
        }
        Setting::write('settings_extra', $extra);

        return self::get('settings');
    }

    private static function depth(mixed $v): int
    {
        return is_array($v) ? 1 + (empty($v) ? 0 : max(array_map(fn ($x) => self::depth($x), $v))) : 0;
    }

    public static function isSettings(string $key): bool
    {
        return $key === 'settings' || isset(self::TOP[$key]);
    }
}
