<?php

namespace App\Livewire\Inventory;

use App\Enums\StockMovementType;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockManager;
use Livewire\Component;
use Livewire\WithPagination;

class Transfer extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $variantId = null;

    public ?int $fromId = null;

    public ?int $toId = null;

    public string $qty = '';

    public string $note = '';

    public function mount(): void
    {
        $this->authorize('inventory.view');
    }

    public function openModal(): void
    {
        $this->authorize('inventory.manage');
        $this->reset(['variantId', 'toId', 'qty', 'note']);
        $this->fromId = (int) (Warehouse::default()?->id);
        $this->showModal = true;
    }

    public function save(StockManager $stock): void
    {
        $this->authorize('inventory.manage');
        $this->validate([
            'variantId' => 'required|exists:product_variants,id',
            'fromId' => 'required|exists:warehouses,id',
            'toId' => 'required|exists:warehouses,id|different:fromId',
            'qty' => 'required|integer|min:1',
        ]);

        $stock->transfer(
            ProductVariant::findOrFail($this->variantId),
            Warehouse::findOrFail($this->fromId),
            Warehouse::findOrFail($this->toId),
            (int) $this->qty,
            $this->note ?: null,
        );

        $this->showModal = false;
        session()->flash('saved', 'Stock transferred.');
    }

    public function render()
    {
        $movements = StockMovement::query()
            ->whereIn('type', [StockMovementType::TransferOut->value, StockMovementType::TransferIn->value])
            ->with(['variant.product', 'warehouse', 'user'])
            ->when($this->search, fn ($q) => $q->whereHas('variant.product', fn ($p) => $p->where('name', 'like', "%{$this->search}%")))
            ->latest()->paginate(20);

        return view('livewire.inventory.transfer', [
            'movements' => $movements,
            'variants' => ProductVariant::with('product')->whereHas('product')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
        ])->layout('components.layouts.app', ['title' => 'Stock Transfer']);
    }
}
