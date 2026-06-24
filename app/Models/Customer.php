<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'name', 'type', 'status', 'phone', 'email', 'address', 'city', 'source', 'notes'])]
class Customer extends Model
{
    use BelongsToCompany, HasFactory;

    /** Total delivered purchase above which a customer is "high value". */
    public const HIGH_VALUE_THRESHOLD = 10000;

    /** Display code like #CUS10001 derived from the id. */
    public function getCodeAttribute(): string
    {
        return 'CUS'.str_pad((string) (10000 + $this->id), 5, '0', STR_PAD_LEFT);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function deliveredOrders(): HasMany
    {
        return $this->hasMany(Order::class)->where('status', OrderStatus::Delivered->value);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function customerNotes(): HasMany
    {
        return $this->hasMany(CustomerNote::class)->latest();
    }
}
