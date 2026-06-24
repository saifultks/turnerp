<?php

namespace App\Enums;

enum IntegrationPlatform: string
{
    case WooCommerce = 'woocommerce';
    case Shopify = 'shopify';
    case CustomWebsite = 'custom';
    case LaravelWebsite = 'laravel';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::WooCommerce => 'WooCommerce',
            self::Shopify => 'Shopify',
            self::CustomWebsite => 'Custom Website',
            self::LaravelWebsite => 'Laravel Website',
            self::Manual => 'Manual API',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])->all();
    }
}
