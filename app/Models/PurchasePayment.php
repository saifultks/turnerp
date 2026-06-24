<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'purchase_id', 'vendor_id', 'type', 'amount', 'method', 'reference', 'proof', 'notes', 'paid_at'])]
class PurchasePayment extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'date'];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'mobile_banking' => 'Mobile Banking',
            'cheque' => 'Cheque',
            default => 'Other',
        };
    }

    public function methodBadge(): string
    {
        return match ($this->method) {
            'cash' => 'bg-green-100 text-green-700',
            'bank_transfer' => 'bg-blue-100 text-blue-700',
            'mobile_banking' => 'bg-purple-100 text-purple-700',
            'cheque' => 'bg-amber-100 text-amber-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }
}
