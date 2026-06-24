<?php

namespace App\Models;

use App\Enums\CampaignChannel;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'channel', 'subject', 'body', 'is_active'])]
class MarketingTemplate extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'channel' => CampaignChannel::class,
            'is_active' => 'boolean',
        ];
    }
}
