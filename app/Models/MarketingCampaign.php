<?php

namespace App\Models;

use App\Enums\CampaignChannel;
use App\Enums\MarketingSegment;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company_id', 'name', 'channel', 'segment', 'audience_type', 'message', 'status',
    'recipients', 'delivered', 'opened', 'clicked', 'conversions', 'sent_at', 'scheduled_at', 'user_id',
])]
class MarketingCampaign extends Model
{
    use BelongsToCompany, HasFactory;

    protected function casts(): array
    {
        return [
            'channel' => CampaignChannel::class,
            'segment' => MarketingSegment::class,
            'sent_at' => 'datetime',
            'scheduled_at' => 'datetime',
        ];
    }

    public function openRate(): float
    {
        return $this->recipients > 0 ? round($this->opened / $this->recipients * 100, 1) : 0.0;
    }

    public function clickRate(): float
    {
        return $this->recipients > 0 ? round($this->clicked / $this->recipients * 100, 1) : 0.0;
    }

    public function conversionRate(): float
    {
        return $this->recipients > 0 ? round($this->conversions / $this->recipients * 100, 1) : 0.0;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'sent' => 'bg-green-100 text-green-700',
            'scheduled' => 'bg-amber-100 text-amber-700',
            'sending' => 'bg-blue-100 text-blue-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }
}
