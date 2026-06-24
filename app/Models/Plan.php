<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Platform-level (not tenant-scoped) — defines the subscription packages you sell.
#[Fillable(['name', 'slug', 'price', 'interval', 'max_users', 'features', 'is_active', 'sort_order'])]
class Plan extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** Months covered by one billing cycle. */
    public function intervalMonths(): int
    {
        return $this->interval === 'yearly' ? 12 : 1;
    }

    /** Normalised monthly price (for MRR). */
    public function monthlyPrice(): float
    {
        return $this->interval === 'yearly' ? (float) $this->price / 12 : (float) $this->price;
    }
}
