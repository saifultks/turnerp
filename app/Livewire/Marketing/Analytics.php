<?php

namespace App\Livewire\Marketing;

use App\Enums\CampaignChannel;
use App\Models\MarketingCampaign;
use Livewire\Component;

class Analytics extends Component
{
    public function mount(): void
    {
        $this->authorize('marketing.view');
    }

    public function render()
    {
        $sent = MarketingCampaign::where('status', 'sent');

        $recipients = (int) (clone $sent)->sum('recipients');
        $delivered = (int) (clone $sent)->sum('delivered');
        $opened = (int) (clone $sent)->sum('opened');
        $clicked = (int) (clone $sent)->sum('clicked');
        $conversions = (int) (clone $sent)->sum('conversions');

        $rate = fn ($n, $d) => $d > 0 ? round($n / $d * 100, 1) : 0;

        // Per-channel performance.
        $byChannel = collect(CampaignChannel::cases())->map(function ($ch) use ($rate) {
            $q = MarketingCampaign::where('status', 'sent')->where('channel', $ch->value);
            $r = (int) (clone $q)->sum('recipients');

            return [
                'label' => $ch->label(), 'color' => $ch->hex(),
                'campaigns' => (clone $q)->count(),
                'recipients' => $r,
                'open' => $rate((int) (clone $q)->sum('opened'), $r),
                'click' => $rate((int) (clone $q)->sum('clicked'), $r),
                'conv' => $rate((int) (clone $q)->sum('conversions'), $r),
            ];
        })->filter(fn ($c) => $c['campaigns'] > 0)->values()->all();

        return view('livewire.marketing.analytics', [
            'kpis' => [
                'recipients' => $recipients, 'delivered' => $delivered,
                'delivery_rate' => $rate($delivered, $recipients),
                'open_rate' => $rate($opened, $recipients),
                'click_rate' => $rate($clicked, $recipients),
                'conversion_rate' => $rate($conversions, $recipients),
            ],
            'byChannel' => $byChannel,
            'top' => MarketingCampaign::where('status', 'sent')->orderByDesc('opened')->limit(10)->get(),
        ])->layout('components.layouts.app', ['title' => 'Marketing Analytics']);
    }
}
