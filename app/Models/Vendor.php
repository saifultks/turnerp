<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_id', 'name', 'code', 'phone', 'email', 'address', 'bank_info', 'opening_balance', 'is_active'])]
class Vendor extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public function totalPurchased(): float
    {
        return (float) $this->purchases()->sum('total');
    }

    public function totalPaid(): float
    {
        return (float) $this->payments()->where('type', 'payment')->sum('amount');
    }

    public function totalReceived(): float
    {
        return (float) $this->payments()->where('type', 'receipt')->sum('amount');
    }

    public function totalDue(): float
    {
        return $this->totalPurchased() + (float) $this->opening_balance - $this->totalPaid() - $this->totalReceived();
    }
}
