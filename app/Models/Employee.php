<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id', 'name', 'designation', 'phone', 'email', 'monthly_salary', 'joining_date', 'is_active',
])]
class Employee extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'monthly_salary' => 'decimal:2',
            'joining_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function salaryPayments(): HasMany
    {
        return $this->hasMany(SalaryPayment::class);
    }
}
