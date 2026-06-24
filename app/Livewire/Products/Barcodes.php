<?php

namespace App\Livewire\Products;

use App\Models\ProductVariant;
use Livewire\Component;
use Livewire\WithPagination;

class Barcodes extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('products.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $variants = ProductVariant::query()
            ->with('product')
            ->whereHas('product')
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('sku', 'like', "%{$this->search}%")
                ->orWhere('barcode', 'like', "%{$this->search}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$this->search}%"))))
            ->orderBy('product_id')
            ->paginate(20);

        return view('livewire.products.barcodes', [
            'variants' => $variants,
        ])->layout('components.layouts.app', ['title' => 'Barcode Items']);
    }
}
