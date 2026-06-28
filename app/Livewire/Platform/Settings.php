<?php

namespace App\Livewire\Platform;

use App\Models\PlatformSetting;
use Livewire\Component;

class Settings extends Component
{
    /** @var array<string, array<string, string>> values[gateway][field] */
    public array $values = [];

    /** Gateways and their editable credential fields. */
    public function schema(): array
    {
        return [
            'stripe' => ['label' => 'Stripe', 'fields' => [
                'secret' => ['Secret Key', 'password'],
                'currency' => ['Currency (e.g. usd)', 'text'],
            ]],
            'sslcommerz' => ['label' => 'SSLCommerz', 'fields' => [
                'store_id' => ['Store ID', 'text'],
                'store_password' => ['Store Password', 'password'],
                'sandbox' => ['Sandbox mode', 'toggle'],
            ]],
            'bkash' => ['label' => 'bKash', 'fields' => [
                'app_key' => ['App Key', 'text'],
                'app_secret' => ['App Secret', 'password'],
                'username' => ['Username', 'text'],
                'password' => ['Password', 'password'],
                'sandbox' => ['Sandbox mode', 'toggle'],
            ]],
            'nagad' => ['label' => 'Nagad', 'fields' => [
                'merchant_id' => ['Merchant ID', 'text'],
                'merchant_private_key' => ['Merchant Private Key', 'textarea'],
                'pg_public_key' => ['PG Public Key', 'textarea'],
                'sandbox' => ['Sandbox mode', 'toggle'],
            ]],
            'eps' => ['label' => 'EPS', 'fields' => [
                'merchant_id' => ['Merchant ID', 'text'],
                'store_id' => ['Store ID', 'text'],
                'username' => ['Username', 'text'],
                'password' => ['Password', 'password'],
                'sandbox' => ['Sandbox mode', 'toggle'],
            ]],
        ];
    }

    public function mount(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);

        foreach ($this->schema() as $gw => $cfg) {
            foreach ($cfg['fields'] as $field => $meta) {
                $this->values[$gw][$field] = (string) PlatformSetting::get("billing.{$gw}.{$field}", $meta[1] === 'toggle' ? '0' : '');
            }
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);

        foreach ($this->schema() as $gw => $cfg) {
            foreach ($cfg['fields'] as $field => $meta) {
                PlatformSetting::put("billing.{$gw}.{$field}", (string) ($this->values[$gw][$field] ?? ''));
            }
        }

        session()->flash('platform', 'Gateway settings saved.');
    }

    public function render()
    {
        return view('livewire.platform.settings', ['schema' => $this->schema()])
            ->layout('components.layouts.platform', ['title' => 'Integrations']);
    }
}
