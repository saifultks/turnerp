<?php

namespace App\Livewire\Inventory;

use App\Enums\StockMovementType;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockManager;
use Livewire\Component;
use Livewire\WithPagination;

class Adjustment extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $variantId = null;

    public ?int $warehouseId = null;

    public string $newQty = '';

    public string $note = '';

    public function mount(): void
    {
        $this->authorize('inventory.view');
    }

    public function openModal(): void
    {
        $this->authorize('inventory.manage');
        $this->reset(['variantId', 'newQty', 'note']);
        $this->warehouseId = (int) (Warehouse::default()?->id);
        $this->showModal = true;
    }

    public function save(StockManager $stock): void
    {
        $this->authorize('inventory.manage');
        $this->validate([
            'variantId' => 'required|exists:product_variants,id',
            'warehouseId' => 'required|exists:warehouses,id',
            'newQty' => 'required|integer|min:0',
        ]);

        $stock->adjust(
            ProductVariant::findOrFail($this->variantId),
            Warehouse::findOrFail($this->warehouseId),
            (int) $this->newQty,
            $this->note ?: null,
        );

        $this->showModal = false;
        session()->flash('saved', 'Stock adjusted.');
    }

    public function render()
    {
        $movements = StockMovement::query()
            ->where('type', StockMovementType::Adjustment->value)
            ->with(['variant.product', 'warehouse', 'user'])
            ->when($this->search, fn ($q) => $q->whereHas('variant.product', fn ($p) => $p->where('name', 'like', "%{$this->search}%")))
            ->latest()->paginate(20);

        return view('livewire.inventory.adjustment', [
            'movements' => $movements,
            'variants' => ProductVariant::with('product')->whereHas('product')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
        ])->layout('components.layouts.app', ['title' => 'Stock Adjustment']);
    }
}
