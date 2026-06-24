<?php

namespace App\Models;

use App\Enums\ClientType;
use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id', 'assigned_to', 'company_name', 'contact_person',
    'phone', 'email', 'address', 'client_type', 'category', 'notes',
])]
class B2bClient extends Model
{
    use BelongsToCompany, HasFactory;

    protected $table = 'b2b_clients';

    protected function casts(): array
    {
        return ['client_type' => ClientType::class];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'b2b_client_id');
    }

    public function deliveredOrders(): HasMany
    {
        return $this->orders()->where('status', OrderStatus::Delivered->value);
    }
}
