<?php

namespace App\Models;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToCompany;
use App\Observers\OrderObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'company_id', 'order_number', 'customer_id', 'b2b_client_id', 'assigned_to', 'source', 'status', 'stock_committed',
    'next_follow_up_at', 'last_contacted_at', 'followup_state',
    'shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city',
    'subtotal', 'discount', 'shipping_charge', 'total', 'advance_paid',
    'final_collected_amount', 'payment_method', 'delivery_date', 'courier_name',
    'delivery_charge', 'tracking_number', 'hold_note', 'cancel_reason', 'notes',
])]
#[ObservedBy([OrderObserver::class])]
class Order extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'source' => OrderSource::class,
            'status' => OrderStatus::class,
            'stock_committed' => 'boolean',
            'payment_method' => PaymentMethod::class,
            'delivery_date' => 'date',
            'next_follow_up_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping_charge' => 'decimal:2',
            'total' => 'decimal:2',
            'advance_paid' => 'decimal:2',
            'final_collected_amount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function b2bClient(): BelongsTo
    {
        return $this->belongsTo(B2bClient::class, 'b2b_client_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function latestFollowUp(): HasOne
    {
        return $this->hasOne(FollowUp::class)->latestOfMany();
    }

    /** Recalculate the order total from its line items. */
    public function recalculateTotals(): void
    {
        $this->subtotal = $this->items()->sum('line_total');
        $this->total = (float) $this->subtotal - (float) $this->discount + (float) $this->shipping_charge;
    }

    public function scopeStatus(Builder $query, OrderStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof OrderStatus ? $status->value : $status);
    }
}
