<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'company_id', 'category_id', 'brand_id', 'name', 'sku', 'unit', 'type', 'description',
    'image_path', 'cost_price', 'selling_price', 'low_stock_threshold', 'status',
])]
class Product extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'low_stock_threshold' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function stocks(): HasManyThrough
    {
        return $this->hasManyThrough(InventoryStock::class, ProductVariant::class);
    }

    /** Total quantity on hand across all variants and warehouses. */
    public function totalStock(): int
    {
        return (int) $this->stocks()->sum('quantity');
    }

    public function isLowStock(): bool
    {
        return $this->totalStock() <= $this->low_stock_threshold;
    }

    /**
     * Stock state for the status badge. Pass a precomputed total (e.g. from a
     * withSum query) to avoid an extra query per row.
     */
    public function stockState(?int $total = null): string
    {
        $total ??= $this->stock_total ?? $this->totalStock();

        return match (true) {
            $total <= 0 => 'out',
            $total <= $this->low_stock_threshold => 'low',
            default => 'in',
        };
    }
}
