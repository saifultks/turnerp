<?php

namespace App\Models;

use App\Enums\CourierServiceType;
use App\Enums\CourierType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'company_id', 'name', 'type', 'service_type', 'phone', 'email', 'website',
    'address', 'coverage_area', 'districts_covered', 'delivery_time',
    'cod_support', 'max_cod_amount', 'weight_limit', 'pickup_time',
    'default_charge', 'is_active',
])]
class Courier extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'type' => CourierType::class,
            'service_type' => CourierServiceType::class,
            'default_charge' => 'decimal:2',
            'max_cod_amount' => 'decimal:2',
            'cod_support' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /** The API integration connected to this courier (if any). */
    public function integration(): HasOne
    {
        return $this->hasOne(IntegrationConnection::class)->where('category', 'courier');
    }

    public static function default(): ?self
    {
        return static::query()->where('is_active', true)->orderBy('id')->first();
    }
}
