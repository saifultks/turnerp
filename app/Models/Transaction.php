<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company_id', 'txn_no', 'type', 'category', 'account', 'to_account', 'amount',
    'payee', 'payment_method', 'status', 'reference', 'description', 'transaction_date', 'user_id',
])]
class Transaction extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    /** Generate the next sequential transaction number for the active company. */
    public static function nextNumber(): string
    {
        $date = now()->format('ymd');
        $seq = static::whereDate('created_at', now()->toDateString())->count() + 1;

        return 'TRX-'.$date.'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }
}
