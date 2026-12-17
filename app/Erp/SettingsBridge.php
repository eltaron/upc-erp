<?php

namespace App\Erp;

use App\Models\Setting;
use Illuminate\Support\Arr;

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
        Setting::write('settings_extra', Arr::except($value, $known));

        return self::get('settings');
    }

    public static function isSettings(string $key): bool
    {
        return $key === 'settings' || isset(self::TOP[$key]);
    }
}
