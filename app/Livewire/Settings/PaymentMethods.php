<?php

namespace App\Livewire\Settings;

use App\Enums\PaymentMethod;
use Livewire\Component;

class PaymentMethods extends Component
{
    /** @var array<string> */
    public array $enabled = [];

    public string $default_payment_method = 'cod';

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $company = auth()->user()->company;
        $this->enabled = $company->setting('payment_methods');
        $this->default_payment_method = $company->setting('default_payment_method');
    }

    public function save(): void
    {
        $this->authorize('settings.manage');
        $this->validate([
            'enabled' => 'array',
            'default_payment_method' => 'required|string',
        ]);
        auth()->user()->company->putSettings([
            'payment_methods' => array_values($this->enabled),
            'default_payment_method' => $this->default_payment_method,
        ]);
        session()->flash('saved', 'Payment methods updated.');
    }

    public function render()
    {
        return view('livewire.settings.payment-methods', [
            'methods' => PaymentMethod::options(),
        ])->layout('components.layouts.app', ['title' => 'Payment Methods']);
    }
}
