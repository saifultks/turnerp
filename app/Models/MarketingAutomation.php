<?php

namespace App\Models;

use App\Enums\CampaignChannel;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'trigger', 'channel', 'description', 'is_active', 'triggered_count'])]
class MarketingAutomation extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'channel' => CampaignChannel::class,
            'is_active' => 'boolean',
        ];
    }

    public function triggerLabel(): string
    {
        return match ($this->trigger) {
            'new_customer' => 'New Customer Welcome',
            'abandoned_cart' => 'Abandoned Cart',
            'post_purchase' => 'Post-Purchase Follow-up',
            'win_back' => 'Win-Back Inactive',
            'birthday' => 'Birthday / Anniversary',
            default => ucfirst(str_replace('_', ' ', $this->trigger)),
        };
    }
}
