<?php

namespace App\Models;

use App\Enums\FollowUpOutcome;
use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id', 'order_id', 'user_id', 'outcome',
    'call_note', 'customer_response', 'status_after', 'next_follow_up_at',
])]
class FollowUp extends Model
{
    use BelongsToCompany;

    protected function casts(): array
    {
        return [
            'outcome' => FollowUpOutcome::class,
            'status_after' => OrderStatus::class,
            'next_follow_up_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
