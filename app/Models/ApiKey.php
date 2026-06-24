<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['company_id', 'name', 'token', 'is_active', 'last_used_at'])]
class ApiKey extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    public static function generateToken(): string
    {
        return 'dtex_'.Str::random(48);
    }
}
