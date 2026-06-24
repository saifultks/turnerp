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
    'company_id', 'order_id', 'product_variant_id', 'quantity', 'reason',
    'product_condition', 'refund_amount', 'restock', 'status', 'notes', 'user_id',
])]
class ReturnRequest extends Model
{
    use BelongsToCompany, HasFactory;

    protected $table = 'returns';

    protected function casts(): array
    {
        return [
            'status' => RmaStatus::class,
            'refund_amount' => 'decimal:2',
            'restock' => 'boolean',
            'quantity' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function events(): MorphMany
    {
        return $this->morphMany(RmaEvent::class, 'eventable')->latest();
    }

    public function getCodeAttribute(): string
    {
        return 'RET-'.$this->created_at->format('ymd').'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }
}
