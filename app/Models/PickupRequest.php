<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'courier_id', 'pickup_date', 'address', 'items_count', 'status', 'note'])]
class PickupRequest extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'items_count' => 'integer',
        ];
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }
}
