<?php

namespace App\Livewire\Billing;

use App\Models\Invoice;
use App\Models\Plan;
use App\Services\Billing\SslCommerzGateway;
use Livewire\Component;

class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('settings.manage');
    }

    public function render(SslCommerzGateway $sslc)
    {
        $company = auth()->user()->company;

        return view('livewire.billing.index', [
            'company' => $company,
            'subscription' => $company?->subscription(),
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'invoices' => Invoice::where('company_id', $company?->id)->latest()->limit(20)->get(),
            'gatewayEnabled' => $sslc->enabled(),
            'currency' => $company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Billing & Plan']);
    }
}
