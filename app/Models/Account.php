<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company_id', 'code', 'name', 'type', 'description', 'is_active',
])]
class Account extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function typeColor(): string
    {
        return match ($this->type) {
            'asset' => 'bg-blue-100 text-blue-700',
            'liability' => 'bg-amber-100 text-amber-700',
            'equity' => 'bg-violet-100 text-violet-700',
            'income' => 'bg-green-100 text-green-700',
            'expense' => 'bg-red-100 text-red-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }
}
