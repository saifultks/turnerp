<?php

namespace App\Livewire\Settings;

use Livewire\Component;

class Notifications extends Component
{
    public bool $new_order_email = true;

    public bool $new_order_sms = false;

    public bool $low_stock_email = true;

    public bool $low_stock_sms = false;

    public bool $delivery_email = true;

    public bool $delivery_sms = true;

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $c = auth()->user()->company;
        $this->new_order_email = (bool) $c->setting('notify_new_order')['email'] ?? true;
        $this->new_order_sms = (bool) ($c->setting('notify_new_order')['sms'] ?? false);
        $this->low_stock_email = (bool) ($c->setting('notify_low_stock')['email'] ?? true);
        $this->low_stock_sms = (bool) ($c->setting('notify_low_stock')['sms'] ?? false);
        $this->delivery_email = (bool) ($c->setting('notify_delivery')['email'] ?? true);
        $this->delivery_sms = (bool) ($c->setting('notify_delivery')['sms'] ?? true);
    }

    public function save(): void
    {
        $this->authorize('settings.manage');
        auth()->user()->company->putSettings([
            'notify_new_order' => ['email' => $this->new_order_email, 'sms' => $this->new_order_sms],
            'notify_low_stock' => ['email' => $this->low_stock_email, 'sms' => $this->low_stock_sms],
            'notify_delivery' => ['email' => $this->delivery_email, 'sms' => $this->delivery_sms],
        ]);
        session()->flash('saved', 'Notification preferences saved.');
    }

    public function render()
    {
        return view('livewire.settings.notifications')
            ->layout('components.layouts.app', ['title' => 'Notifications']);
    }
}
