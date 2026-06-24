<?php

namespace App\Livewire\Inventory;

use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\StockManager;
use Livewire\Component;

class StockTaking extends Component
{
    public ?int $warehouseId = null;

    public string $search = '';

    /** variantId => counted quantity */
    public array $counted = [];

    public function mount(): void
    {
        $this->authorize('inventory.manage');
        $this->warehouseId = (int) (Warehouse::default()?->id);
        $this->loadCounts();
    }

    public function updatedWarehouseId(): void
    {
        $this->loadCounts();
    }

    private function variants()
    {
        return ProductVariant::with(['product', 'stocks'])
            ->whereHas('product')
            ->when($this->search, fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$this->search}%")))
            ->get();
    }

    private function loadCounts(): void
    {
        $this->counted = [];
        foreach ($this->variants() as $v) {
            $this->counted[$v->id] = (int) $v->stocks->where('warehouse_id', $this->warehouseId)->sum('quantity');
        }
    }

    public function submit(StockManager $stock): void
    {
        $this->authorize('inventory.manage');
        $this->validate(['warehouseId' => 'required|exists:warehouses,id']);

        $warehouse = Warehouse::findOrFail($this->warehouseId);
        $changed = 0;
        foreach ($this->variants() as $v) {
            $current = (int) $v->stocks->where('warehouse_id', $this->warehouseId)->sum('quantity');
            $new = max(0, (int) ($this->counted[$v->id] ?? $current));
            if ($new !== $current) {
                $stock->adjust($v, $warehouse, $new, 'Stock taking');
                $changed++;
            }
        }

        $this->loadCounts();
        session()->flash('saved', "Stock take complete. {$changed} variants updated.");
    }

    public function render()
    {
        return view('livewire.inventory.stock-taking', [
            'variants' => $this->variants(),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
        ])->layout('components.layouts.app', ['title' => 'Stock Taking']);
    }
}
