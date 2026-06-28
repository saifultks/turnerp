<?php

namespace App\Support;

/**
 * Gateable SaaS modules. A plan enables a subset of these; the tenant's active
 * plan decides which appear in the sidebar and are reachable. Core modules
 * (dashboard, orders, products, inventory, customers, settings) are always on
 * and intentionally not listed here.
 */
class Features
{
    /** @return array<string, string> key => human label */
    public static function all(): array
    {
        return [
            'pos' => 'POS / Quick Sales',
            'b2b' => 'B2B Workspace',
            'courier' => 'Courier & Shipping',
            'returns' => 'Returns & Exchange',
            'finance' => 'Finance',
            'reports' => 'Reports & BI',
            'marketing' => 'Marketing',
            'purchases' => 'Purchases',
            'integrations' => 'API & Integrations',
        ];
    }

    /** @return string[] */
    public static function keys(): array
    {
        return array_keys(static::all());
    }

    public static function label(string $key): string
    {
        return static::all()[$key] ?? ucfirst($key);
    }
}
