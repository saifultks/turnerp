<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'type', 'format', 'params', 'frequency', 'next_run', 'email', 'user_id'])]
class SavedReport extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'next_run' => 'date',
        ];
    }
}
