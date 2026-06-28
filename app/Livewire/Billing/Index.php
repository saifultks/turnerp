<?php

namespace App\Livewire\Billing;

use App\Models\Invoice;
use App\Models\Plan;
use App\Services\Billing\GatewayManager;
use Livewire\Component;

class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('settings.manage');
    }

    public function render(GatewayManager $gateways)
    {
        $company = auth()->user()->company;
        $sub = $company?->subscription();

        $enabled = collect($gateways->enabled())->map(fn ($g) => $g->label())->all();

        return view('livewire.billing.index', [
            'company' => $company,
            'subscription' => $sub,
            'currentPlanPrice' => $sub && $sub->isActive() ? (float) ($sub->plan?->monthlyPrice() ?? 0) : null,
            'currentPlanId' => $sub && $sub->isActive() ? $sub->plan_id : null,
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'invoices' => Invoice::where('company_id', $company?->id)->latest()->limit(20)->get(),
            'gateways' => $enabled,           // key => label, only configured ones
            'gatewayEnabled' => count($enabled) > 0,
            'currency' => $company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Billing & Plan']);
    }
}
