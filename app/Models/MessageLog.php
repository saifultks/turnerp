<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company_id', 'channel', 'provider', 'to_address',
    'subject', 'body', 'status', 'error', 'meta',
])]
class MessageLog extends Model
{
    use BelongsToCompany, HasFactory;

    protected $table = 'messages';

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }
}
