<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Not tenant-scoped: the platform admin manages these across all companies.
#[Fillable(['company_id', 'plan_id', 'status', 'amount', 'started_at', 'ends_at', 'cancelled_at'])]
class Subscription extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'started_at' => 'date',
            'ends_at' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** Active = not cancelled/expired and within the paid period. */
    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        return $this->ends_at === null || ! $this->ends_at->isPast();
    }

    public function daysLeft(): ?int
    {
        return $this->ends_at ? (int) now()->startOfDay()->diffInDays($this->ends_at->startOfDay(), false) : null;
    }
}
