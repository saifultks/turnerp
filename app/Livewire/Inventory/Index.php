<?php

namespace App\Livewire\Inventory;

use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\StockManager;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $warehouse = '';

    #[Url]
    public bool $lowStockOnly = false;

    // Stock operation modal
    public bool $showOpModal = false;

    public ?int $opVariantId = null;

    public string $opVariantLabel = '';

    public string $opType = 'in';          // in | out | adjust

    public ?int $opWarehouse = null;

    public string $opQty = '';

    public string $opNote = '';

    // Transfer modal
    public bool $showTransferModal = false;

    public ?int $trVariantId = null;

    public string $trVariantLabel = '';

    public ?int $trFrom = null;

    public ?int $trTo = null;

    public string $trQty = '';

    public string $trNote = '';

    public function mount(): void
    {
        $this->authorize('inventory.view');
        $this->warehouse = (string) (Warehouse::default()?->id ?? '');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openOp(int $variantId, string $type): void
    {
        $this->authorize('inventory.manage');
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        $this->reset(['opQty', 'opNote']);
        $this->opVariantId = $variantId;
        $this->opVariantLabel = $variant->product->name.' — '.$variant->label();
        $this->opType = $type;
        $this->opWarehouse = (int) ($this->warehouse ?: Warehouse::default()?->id);
        $this->showOpModal = true;
    }

    public function saveOp(StockManager $stock): void
    {
        $this->authorize('inventory.manage');
        $data = $this->validate([
            'opWarehouse' => 'required|exists:warehouses,id',
            'opQty' => 'required|integer|min:0',
        ]);

        $variant = ProductVariant::findOrFail($this->opVariantId);
        $warehouse = Warehouse::findOrFail($data['opWarehouse']);
        $qty = (int) $data['opQty'];

        match ($this->opType) {
            'in' => $stock->stockIn($variant, $warehouse, $qty, $this->opNote ?: null),
            'out' => $stock->stockOut($variant, $warehouse, $qty, $this->opNote ?: null),
            'adjust' => $stock->adjust($variant, $warehouse, $qty, $this->opNote ?: null),
            default => throw ValidationException::withMessages(['opType' => 'Invalid operation.']),
        };

        $this->showOpModal = false;
        session()->flash('saved', 'Stock updated.');
    }

    public function openTransfer(int $variantId): void
    {
        $this->authorize('inventory.manage');
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        $this->reset(['trQty', 'trNote', 'trTo']);
        $this->trVariantId = $variantId;
        $this->trVariantLabel = $variant->product->name.' — '.$variant->label();
        $this->trFrom = (int) ($this->warehouse ?: Warehouse::default()?->id);
        $this->showTransferModal = true;
    }

    public function saveTransfer(StockManager $stock): void
    {
        $this->authorize('inventory.manage');
        $data = $this->validate([
            'trFrom' => 'required|exists:warehouses,id',
            'trTo' => 'required|exists:warehouses,id|different:trFrom',
            'trQty' => 'required|integer|min:1',
        ]);

        $stock->transfer(
            ProductVariant::findOrFail($this->trVariantId),
            Warehouse::findOrFail($data['trFrom']),
            Warehouse::findOrFail($data['trTo']),
            (int) $data['trQty'],
            $this->trNote ?: null,
        );

        $this->showTransferModal = false;
        session()->flash('saved', 'Stock transferred.');
    }

    public function render()
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $variants = ProductVariant::query()
            ->with(['product', 'stocks'])
            ->whereHas('product')
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('sku', 'like', "%{$this->search}%")
                ->orWhere('color', 'like', "%{$this->search}%")
                ->orWhere('size', 'like', "%{$this->search}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$this->search}%"))))
            ->orderBy('product_id')
            ->paginate(20);

        // Decorate each variant with warehouse + total quantities.
        $rows = $variants->getCollection()->map(function (ProductVariant $v) {
            $whQty = $this->warehouse
                ? (int) $v->stocks->where('warehouse_id', (int) $this->warehouse)->sum('quantity')
                : null;
            $total = (int) $v->stocks->sum('quantity');

            return [
                'variant' => $v,
                'whQty' => $whQty,
                'total' => $total,
                'low' => $total <= ($v->product->low_stock_threshold ?? 5),
            ];
        });

        if ($this->lowStockOnly) {
            $rows = $rows->filter(fn ($r) => $r['low']);
        }

        return view('livewire.inventory.index', [
            'variants' => $variants,
            'rows' => $rows,
            'warehouses' => $warehouses,
        ])->layout('components.layouts.app', ['title' => 'Inventory']);
    }
}
