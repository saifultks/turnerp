<?php

namespace App\Livewire\Marketing;

use App\Enums\CampaignChannel;
use App\Models\MarketingAutomation;
use Livewire\Component;

class Automations extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $trigger = 'new_customer';

    public string $channel = 'email';

    public ?string $description = null;

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('marketing.view');
    }

    public function create(): void
    {
        $this->authorize('marketing.manage');
        $this->reset(['editingId', 'name', 'description']);
        $this->trigger = 'new_customer';
        $this->channel = 'email';
        $this->is_active = true;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('marketing.manage');
        $a = MarketingAutomation::findOrFail($id);
        $this->editingId = $a->id;
        $this->name = $a->name;
        $this->trigger = $a->trigger;
        $this->channel = $a->channel->value;
        $this->description = $a->description;
        $this->is_active = $a->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('marketing.manage');
        $data = $this->validate([
            'name' => 'required|string|max:160',
            'trigger' => 'required|string',
            'channel' => 'required|string',
            'description' => 'nullable|string|max:300',
            'is_active' => 'boolean',
        ]);

        MarketingAutomation::updateOrCreate(['id' => $this->editingId], $data);
        $this->showModal = false;
        session()->flash('saved', 'Automation saved.');
    }

    public function toggle(int $id): void
    {
        $this->authorize('marketing.manage');
        $a = MarketingAutomation::findOrFail($id);
        $a->update(['is_active' => ! $a->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorize('marketing.manage');
        MarketingAutomation::findOrFail($id)->delete();
        session()->flash('saved', 'Automation deleted.');
    }

    public function render()
    {
        return view('livewire.marketing.automations', [
            'automations' => MarketingAutomation::latest()->get(),
            'channels' => CampaignChannel::options(),
            'triggers' => [
                'new_customer' => 'New Customer Welcome',
                'abandoned_cart' => 'Abandoned Cart',
                'post_purchase' => 'Post-Purchase Follow-up',
                'win_back' => 'Win-Back Inactive',
                'birthday' => 'Birthday / Anniversary',
            ],
        ])->layout('components.layouts.app', ['title' => 'Automations']);
    }
}
