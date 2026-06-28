<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Global landlord settings (payment gateway credentials, etc.). Not tenant
 * scoped. Values are cached as a single map and busted on write.
 */
class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'platform_settings_map';

    /** @return array<string, ?string> */
    public static function map(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $v = static::map()[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
