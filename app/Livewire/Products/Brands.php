<?php

namespace App\Livewire\Products;

use App\Models\Brand;
use Livewire\Component;
use Livewire\WithPagination;

class Brands extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public function mount(): void
    {
        $this->authorize('products.view');
    }

    public function create(): void
    {
        $this->authorize('products.manage');
        $this->reset(['editingId', 'name']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('products.manage');
        $b = Brand::findOrFail($id);
        $this->editingId = $b->id;
        $this->name = $b->name;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('products.manage');
        $this->validate(['name' => 'required|string|max:120']);
        Brand::updateOrCreate(['id' => $this->editingId], ['name' => trim($this->name)]);
        $this->showModal = false;
        session()->flash('saved', 'Brand saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('products.manage');
        Brand::findOrFail($id)->delete();
        session()->flash('saved', 'Brand deleted.');
    }

    public function render()
    {
        return view('livewire.products.brands', [
            'brands' => Brand::withCount('products')
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orderBy('name')->paginate(15),
        ])->layout('components.layouts.app', ['title' => 'Brands']);
    }
}
