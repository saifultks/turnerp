<?php

namespace App\Models;

use App\Enums\RmaStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'company_id', 'order_id', 'old_variant_id', 'new_variant_id', 'quantity',
    'reason', 'adjustment_amount', 'status', 'notes', 'user_id',
])]
class Exchange extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RmaStatus::class,
            'adjustment_amount' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function oldVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'old_variant_id');
    }

    public function newVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'new_variant_id');
    }

    public function events(): MorphMany
    {
        return $this->morphMany(RmaEvent::class, 'eventable')->latest();
    }

    public function getCodeAttribute(): string
    {
        return 'EXC-'.$this->created_at->format('ymd').'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }
}
