<?php

namespace App\Livewire\Settings;

use Livewire\Component;

class SystemPreferences extends Component
{
    public bool $low_stock_alerts = true;

    public bool $auto_order_status = true;

    public bool $email_notifications = true;

    public bool $whatsapp_notifications = false;

    public bool $two_factor = false;

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $c = auth()->user()->company;
        foreach (['low_stock_alerts', 'auto_order_status', 'email_notifications', 'whatsapp_notifications', 'two_factor'] as $k) {
            $this->{$k} = (bool) $c->setting($k);
        }
    }

    public function save(): void
    {
        $this->authorize('settings.manage');
        auth()->user()->company->putSettings([
            'low_stock_alerts' => $this->low_stock_alerts,
            'auto_order_status' => $this->auto_order_status,
            'email_notifications' => $this->email_notifications,
            'whatsapp_notifications' => $this->whatsapp_notifications,
            'two_factor' => $this->two_factor,
        ]);
        session()->flash('saved', 'System preferences saved.');
    }

    public function render()
    {
        return view('livewire.settings.system-preferences')
            ->layout('components.layouts.app', ['title' => 'System Preferences']);
    }
}
