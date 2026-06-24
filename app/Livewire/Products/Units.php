<?php

namespace App\Livewire\Products;

use App\Models\Unit;
use Livewire\Component;
use Livewire\WithPagination;

class Units extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public ?string $short_code = null;

    public function mount(): void
    {
        $this->authorize('products.view');
    }

    public function create(): void
    {
        $this->authorize('products.manage');
        $this->reset(['editingId', 'name', 'short_code']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('products.manage');
        $u = Unit::findOrFail($id);
        $this->editingId = $u->id;
        $this->name = $u->name;
        $this->short_code = $u->short_code;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('products.manage');
        $this->validate(['name' => 'required|string|max:60', 'short_code' => 'nullable|string|max:20']);
        Unit::updateOrCreate(['id' => $this->editingId], ['name' => trim($this->name), 'short_code' => $this->short_code]);
        $this->showModal = false;
        session()->flash('saved', 'Unit saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('products.manage');
        Unit::findOrFail($id)->delete();
        session()->flash('saved', 'Unit deleted.');
    }

    public function render()
    {
        return view('livewire.products.units', [
            'units' => Unit::when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orderBy('name')->paginate(15),
        ])->layout('components.layouts.app', ['title' => 'Units']);
    }
}
