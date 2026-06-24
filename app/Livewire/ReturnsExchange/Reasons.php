<?php

namespace App\Livewire\ReturnsExchange;

use App\Models\ReturnReason;
use Livewire\Component;

class Reasons extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $applies_to = 'both';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('returns.view');
    }

    public function create(): void
    {
        $this->authorize('returns.manage');
        $this->reset(['editingId', 'name']);
        $this->applies_to = 'both';
        $this->is_active = true;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('returns.manage');
        $r = ReturnReason::findOrFail($id);
        $this->editingId = $r->id;
        $this->name = $r->name;
        $this->applies_to = $r->applies_to;
        $this->is_active = $r->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('returns.manage');
        $data = $this->validate([
            'name' => 'required|string|max:120',
            'applies_to' => 'required|in:return,exchange,both',
            'is_active' => 'boolean',
        ]);
        ReturnReason::updateOrCreate(['id' => $this->editingId], $data);
        $this->showModal = false;
        session()->flash('saved', 'Reason saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('returns.manage');
        ReturnReason::findOrFail($id)->delete();
        session()->flash('saved', 'Reason removed.');
    }

    public function render()
    {
        return view('livewire.returns-exchange.reasons', [
            'reasons' => ReturnReason::orderBy('name')->get(),
        ])->layout('components.layouts.app', ['title' => 'Return Reasons']);
    }
}
