<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id', 'product_id', 'color', 'size', 'sku', 'barcode', 'price', 'is_active',
])]
class ProductVariant extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
    }

    /** Selling price: variant override when set, otherwise the product price. */
    public function effectivePrice(): float
    {
        return (float) ($this->price ?? $this->product?->selling_price ?? 0);
    }

    public function totalStock(): float
    {
        return (float) $this->stocks()->sum('quantity');
    }

    public function label(): string
    {
        return collect([$this->color, $this->size])->filter()->implode(' / ') ?: 'Default';
    }
}
