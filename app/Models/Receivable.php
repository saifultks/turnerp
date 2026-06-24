<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company_id', 'party', 'reference', 'amount', 'paid_amount', 'invoice_date', 'due_date', 'status', 'notes',
])]
class Receivable extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'invoice_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function getOutstandingAttribute(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }

    /** Days overdue bucket key for aging reports. */
    public function agingBucket(): string
    {
        $days = $this->due_date ? now()->startOfDay()->diffInDays($this->due_date->startOfDay(), false) * -1 : 0;
        if ($days <= 30) {
            return '0-30';
        }
        if ($days <= 60) {
            return '31-60';
        }
        if ($days <= 90) {
            return '61-90';
        }

        return '90+';
    }
}
