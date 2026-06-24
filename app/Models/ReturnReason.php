<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'applies_to', 'is_active'])]
class ReturnReason extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
