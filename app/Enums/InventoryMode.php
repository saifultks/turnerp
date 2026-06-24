<?php

namespace App\Enums;

/**
 * Inventory display/behaviour modes. Add a new case here (plus a small view
 * branch) to support more business types in future — e.g. Electronics (IMEI),
 * Grocery (batch/expiry). `usesSizeMatrix()` drives the apparel size grid.
 */
enum InventoryMode: string
{
    case General = 'general';
    case Clothing = 'clothing';

    public function label(): string
    {
        return match ($this) {
            self::General => 'General',
            self::Clothing => 'Clothing / Apparel',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::General => 'Simple per-product stock — no size/colour breakdown.',
            self::Clothing => 'Size-wise stock grid (S, M, L, XL...) per product.',
        };
    }

    /** Whether products use the size-variant matrix UI. */
    public function usesSizeMatrix(): bool
    {
        return $this === self::Clothing;
    }

    /** @return array<string, string> for select inputs */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all();
    }
}
