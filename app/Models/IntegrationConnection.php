<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\IntegrationProviders;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id', 'category', 'platform', 'name', 'base_url',
    'credentials', 'is_active', 'status', 'courier_id', 'last_synced_at',
])]
class IntegrationConnection extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
            'credentials' => 'encrypted:array',
        ];
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    /** A single credential value by key. */
    public function cred(string $key, $default = null)
    {
        return data_get($this->credentials, $key, $default);
    }

    public function providerLabel(): string
    {
        return IntegrationProviders::label((string) $this->category, (string) $this->platform);
    }

    public function isConnected(): bool
    {
        return $this->status === 'connected';
    }
}
