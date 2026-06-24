<?php

namespace App\Livewire\Settings;

use App\Models\ApiKey;
use App\Models\Courier;
use App\Models\IntegrationConnection;
use App\Services\Messaging\Messenger;
use App\Support\IntegrationProviders;
use Illuminate\Support\Facades\Http;
use Livewire\Component;

class Integrations extends Component
{
    // Connect / edit modal
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $category = 'courier';

    public string $provider = '';

    public string $name = '';

    public ?int $courier_id = null;

    public bool $is_active = true;

    /** Dynamic credential values keyed by field name. */
    public array $creds = [];

    // Test recipient for email/SMS gateways (defaults to the owner)
    public string $testRecipient = '';

    // API key
    public string $keyName = '';

    public ?string $newToken = null;

    public function mount(): void
    {
        $this->authorize('settings.manage');
    }

    public function connect(string $category, string $provider): void
    {
        $this->reset(['editingId', 'name', 'courier_id', 'creds']);
        $this->category = $category;
        $this->provider = $provider;
        $this->name = IntegrationProviders::label($category, $provider);
        $this->is_active = true;

        // Prefill default field values (e.g. base URLs).
        foreach (IntegrationProviders::fields($category, $provider) as $key => $def) {
            $this->creds[$key] = $def['default'] ?? '';
        }
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $c = IntegrationConnection::findOrFail($id);
        $this->editingId = $c->id;
        $this->category = $c->category;
        $this->provider = $c->platform;
        $this->name = $c->name;
        $this->courier_id = $c->courier_id;
        $this->is_active = $c->is_active;
        $this->creds = $c->credentials ?? [];
        $this->showModal = true;
    }

    public function save(): void
    {
        $fields = IntegrationProviders::fields($this->category, $this->provider);

        $rules = ['name' => 'required|string|max:255'];
        if ($this->category === 'courier') {
            $rules['courier_id'] = 'nullable|exists:couriers,id';
        }
        foreach ($fields as $key => $def) {
            $rules["creds.{$key}"] = ($def['required'] ?? false) ? 'required|string' : 'nullable|string';
        }
        $this->validate($rules);

        IntegrationConnection::updateOrCreate(
            ['id' => $this->editingId],
            [
                'category' => $this->category,
                'platform' => $this->provider,
                'name' => $this->name,
                'base_url' => $this->creds['base_url'] ?? null,
                'credentials' => $this->creds,
                'courier_id' => $this->category === 'courier' ? $this->courier_id : null,
                'is_active' => $this->is_active,
            ]
        );

        $this->showModal = false;
        session()->flash('saved', 'Integration saved. Use "Test" to verify the connection.');
    }

    public function test(int $id): void
    {
        $c = IntegrationConnection::findOrFail($id);

        if ($c->category === 'messaging') {
            $this->testMessaging($c);

            return;
        }

        $url = $c->cred('base_url') ?: $c->base_url;

        if (! $url) {
            $c->update(['status' => 'connected']);
            session()->flash('saved', "{$c->name}: marked connected (no base URL to probe).");

            return;
        }

        $ok = false;
        try {
            // Any HTTP response (even 401/404) means the endpoint is reachable.
            $ok = Http::timeout(8)->get($url)->status() < 500;
        } catch (\Throwable $e) {
            $ok = false;
        }

        $c->update(['status' => $ok ? 'connected' : 'error']);
        session()->flash($ok ? 'saved' : 'error', $ok ? "{$c->name}: endpoint reachable ✓" : "{$c->name}: could not reach {$url}");
    }

    /** Send a real test message through a messaging gateway to the owner. */
    protected function testMessaging(IntegrationConnection $c): void
    {
        $messenger = app(Messenger::class);

        if ($c->platform === 'smtp') {
            $to = $this->testRecipient ?: auth()->user()->email;
            $log = $messenger->email(
                $to,
                config('app.name').' — test email',
                'This is a test email confirming your SMTP integration is working. ✅',
                ['type' => 'test'],
                $c,
            );
        } else {
            $to = $this->testRecipient ?: (auth()->user()->company?->phone ?? '');
            if (! $to) {
                session()->flash('error', "{$c->name}: set a test recipient number first.");

                return;
            }
            $log = $messenger->sms($to, config('app.name').': test SMS confirming your gateway works.', ['type' => 'test'], $c);
        }

        $c->update(['status' => $log->isSent() ? 'connected' : 'error']);
        session()->flash(
            $log->isSent() ? 'saved' : 'error',
            $log->isSent()
                ? "{$c->name}: test message sent to {$to} ✓"
                : "{$c->name}: failed — ".($log->error ?? 'unknown error'),
        );
    }

    public function sync(int $id): void
    {
        $c = IntegrationConnection::findOrFail($id);
        $c->update(['last_synced_at' => now(), 'status' => 'connected']);
        session()->flash('saved', "{$c->name}: sync triggered. Inbound orders flow via the API; outbound product/stock sync runs on schedule.");
    }

    public function toggle(int $id): void
    {
        $c = IntegrationConnection::findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);
        session()->flash('saved', $c->name.' '.($c->is_active ? 'enabled' : 'disabled').'.');
    }

    public function delete(int $id): void
    {
        IntegrationConnection::findOrFail($id)->delete();
        session()->flash('saved', 'Integration removed.');
    }

    public function generateKey(): void
    {
        $this->validate(['keyName' => 'required|string|max:255']);
        $token = ApiKey::generateToken();
        ApiKey::create(['name' => $this->keyName, 'token' => $token, 'is_active' => true]);
        $this->newToken = $token;
        $this->keyName = '';
        session()->flash('saved', 'API key generated — copy it now, it is shown once.');
    }

    public function revokeKey(int $id): void
    {
        ApiKey::findOrFail($id)->update(['is_active' => false]);
        session()->flash('saved', 'API key revoked.');
    }

    public function render()
    {
        return view('livewire.settings.integrations', [
            'registry' => IntegrationProviders::all(),
            'categories' => IntegrationProviders::categories(),
            'connections' => IntegrationConnection::with('courier')->latest()->get()->groupBy('category'),
            'modalFields' => $this->provider ? IntegrationProviders::fields($this->category, $this->provider) : [],
            'couriers' => Courier::orderBy('name')->get(),
            'apiKeys' => ApiKey::latest()->get(),
        ])->layout('components.layouts.app', ['title' => 'API Integration']);
    }
}
