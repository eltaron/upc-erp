<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value site & company settings (general, contact, social, seo, hero, stats,
 * values, timeline, why_us, solar, company…). Read through setting('contact.phone').
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    private const CACHE = 'upc.settings';

    /** All settings as [key => value], cached until the next write. */
    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE, fn () => static::query()->pluck('value', 'key')->all());
    }

    /** Dot-notation read: Setting::read('contact.phone') */
    public static function read(string $path, mixed $default = null): mixed
    {
        return Arr::get(static::allCached(), $path, $default);
    }

    public static function write(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE));
        static::deleted(fn () => Cache::forget(self::CACHE));
    }
}
