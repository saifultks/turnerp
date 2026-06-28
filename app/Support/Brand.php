<?php

namespace App\Support;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Storage;

/**
 * Platform-level (landlord) branding — the software name, logo, tagline and
 * accent shown on the platform host and anywhere there is no tenant context.
 * Set from Platform → Branding; falls back to config/app defaults.
 */
class Brand
{
    public static function name(): string
    {
        return PlatformSetting::get('platform.name', config('app.name', 'DTEX'));
    }

    public static function tagline(): string
    {
        return PlatformSetting::get('platform.tagline', 'Commerce ERP');
    }

    public static function color(): string
    {
        return PlatformSetting::get('platform.color', '#6366f1');
    }

    public static function logo(): ?string
    {
        return PlatformSetting::get('platform.logo');
    }

    public static function logoUrl(): ?string
    {
        $logo = self::logo();

        return $logo ? Storage::disk('public')->url($logo) : null;
    }

    public static function initial(): string
    {
        return strtoupper(substr(self::name(), 0, 1)) ?: 'D';
    }
}
