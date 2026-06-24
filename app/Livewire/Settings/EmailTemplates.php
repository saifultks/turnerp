<?php

namespace App\Livewire\Settings;

use Livewire\Component;

class EmailTemplates extends Component
{
    /** @var array<string, array{subject:string, body:string}> */
    public array $templates = [];

    public const EVENTS = [
        'order_confirmation' => 'Order Confirmation',
        'shipping_update' => 'Shipping Update',
        'delivery_confirmation' => 'Delivery Confirmation',
        'abandoned_cart' => 'Abandoned Cart',
        'password_reset' => 'Password Reset',
    ];

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $saved = auth()->user()->company->setting('email_templates') ?? [];
        foreach (self::EVENTS as $key => $label) {
            $this->templates[$key] = [
                'subject' => $saved[$key]['subject'] ?? $label.' — {company}',
                'body' => $saved[$key]['body'] ?? "Hi {name},\n\nThis is your ".strtolower($label).' notification.',
            ];
        }
    }

    public function save(): void
    {
        $this->authorize('settings.manage');
        auth()->user()->company->putSettings(['email_templates' => $this->templates]);
        session()->flash('saved', 'Email templates saved.');
    }

    public function render()
    {
        return view('livewire.settings.email-templates', [
            'events' => self::EVENTS,
        ])->layout('components.layouts.app', ['title' => 'Email Templates']);
    }
}
