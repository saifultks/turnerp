<?php

namespace App\Livewire\Inventory;

use App\Models\Warehouse;
use Livewire\Component;

class Warehouses extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public ?string $code = null;

    public ?string $address = null;

    public bool $is_default = false;

    public function mount(): void
    {
        $this->authorize('inventory.manage');
    }

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'code', 'address', 'is_default']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $w = Warehouse::findOrFail($id);
        $this->editingId = $w->id;
        $this->name = $w->name;
        $this->code = $w->code;
        $this->address = $w->address;
        $this->is_default = $w->is_default;
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'is_default' => 'boolean',
        ]);

        $warehouse = Warehouse::updateOrCreate(['id' => $this->editingId], $data);

        if ($this->is_default) {
            Warehouse::where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        }

        $this->showModal = false;
        session()->flash('saved', 'Warehouse saved.');
    }

    public function render()
    {
        return view('livewire.inventory.warehouses', [
            'warehouses' => Warehouse::orderByDesc('is_default')->orderBy('name')->get(),
        ])->layout('components.layouts.app', ['title' => 'Warehouses']);
    }
}
