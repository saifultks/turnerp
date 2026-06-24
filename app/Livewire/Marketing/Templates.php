<?php

namespace App\Livewire\Marketing;

use App\Enums\CampaignChannel;
use App\Models\MarketingTemplate;
use Livewire\Component;

class Templates extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $channel = 'email';

    public ?string $subject = null;

    public ?string $body = null;

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('marketing.view');
    }

    public function create(): void
    {
        $this->authorize('marketing.manage');
        $this->reset(['editingId', 'name', 'subject', 'body']);
        $this->channel = 'email';
        $this->is_active = true;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('marketing.manage');
        $t = MarketingTemplate::findOrFail($id);
        $this->editingId = $t->id;
        $this->name = $t->name;
        $this->channel = $t->channel->value;
        $this->subject = $t->subject;
        $this->body = $t->body;
        $this->is_active = $t->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('marketing.manage');
        $data = $this->validate([
            'name' => 'required|string|max:160',
            'channel' => 'required|string',
            'subject' => 'nullable|string|max:200',
            'body' => 'required|string',
            'is_active' => 'boolean',
        ]);

        MarketingTemplate::updateOrCreate(['id' => $this->editingId], $data);
        $this->showModal = false;
        session()->flash('saved', 'Template saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('marketing.manage');
        MarketingTemplate::findOrFail($id)->delete();
        session()->flash('saved', 'Template deleted.');
    }

    public function render()
    {
        return view('livewire.marketing.templates', [
            'templates' => MarketingTemplate::latest()->get(),
            'channels' => CampaignChannel::options(),
        ])->layout('components.layouts.app', ['title' => 'Templates']);
    }
}
