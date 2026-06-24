<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'phone', 'email', 'tag', 'type', 'subscribed', 'source'])]
class MarketingContact extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'subscribed' => 'boolean',
        ];
    }
}
