<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id', 'vendor_id', 'warehouse_id', 'purchase_number', 'purchase_date',
    'status', 'subtotal', 'discount', 'tax', 'shipping_cost', 'total', 'paid', 'due',
    'notes', 'received_at',
])]
class Purchase extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'received_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'paid' => 'decimal:2',
            'due' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public static function generateNumber(): string
    {
        $count = static::withoutGlobalScopes()
            ->where('company_id', Tenancy::id())
            ->count();

        return sprintf('PO-%06d', $count + 1);
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'draft' => 'bg-slate-100 text-slate-600',
            'ordered' => 'bg-blue-100 text-blue-700',
            'received' => 'bg-green-100 text-green-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'ordered' => 'Ordered',
            'received' => 'Received',
            default => ucfirst($this->status),
        };
    }
}
