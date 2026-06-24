<?php

namespace App\Livewire\Products;

use App\Models\Category;
use Livewire\Component;
use Livewire\WithPagination;

class Categories extends Component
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
        $c = Category::findOrFail($id);
        $this->editingId = $c->id;
        $this->name = $c->name;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('products.manage');
        $this->validate(['name' => 'required|string|max:120']);
        Category::updateOrCreate(['id' => $this->editingId], ['name' => trim($this->name)]);
        $this->showModal = false;
        session()->flash('saved', 'Category saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('products.manage');
        Category::findOrFail($id)->delete();
        session()->flash('saved', 'Category deleted.');
    }

    public function render()
    {
        return view('livewire.products.categories', [
            'categories' => Category::withCount('products')
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orderBy('name')->paginate(15),
        ])->layout('components.layouts.app', ['title' => 'Categories']);
    }
}
