<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company_id', 'name', 'type', 'account_number', 'branch', 'opening_balance', 'current_balance', 'is_active',
])]
class BankAccount extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'cash' => 'Cash',
            'mobile' => 'Mobile Banking',
            default => 'Bank',
        };
    }
}
