<?php

namespace App\Livewire\Inventory;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockManager;
use App\Support\Tenancy;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Overview extends Component
{
    use WithFileUploads, WithPagination;

    /** Size columns for the matrix (matches the spec's apparel sizing). */
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $brand = '';

    #[Url]
    public string $warehouse = '';

    #[Url]
    public string $tab = 'all';

    #[Url]
    public int $perPage = 10;

    public ?int $selectedId = null;

    public string $drawerTab = 'overview';

    // Adjust modal (product-scoped)
    public bool $showAdjust = false;

    public ?int $adjProductId = null;

    public ?int $adjWarehouse = null;

    public array $adjQty = [];

    // Transfer modal (product-scoped)
    public bool $showTransfer = false;

    public ?int $trProductId = null;

    public ?int $trVariantId = null;

    public ?int $trFrom = null;

    public ?int $trTo = null;

    public string $trQty = '';

    // Import
    public bool $showImport = false;

    public $importFile = null;

    public function mount(): void
    {
        $this->authorize('inventory.view');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'category', 'brand', 'warehouse', 'tab', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'category', 'brand', 'warehouse', 'tab']);
        $this->resetPage();
    }

    /** Quantity for a variant, optionally restricted to one warehouse. */
    private function variantQty(ProductVariant $v, ?int $warehouseId): int
    {
        return (int) $v->stocks
            ->when($warehouseId, fn ($s) => $s->where('warehouse_id', $warehouseId))
            ->sum('quantity');
    }

    /** Build the size map + total for a product in the selected warehouse scope. */
    private function matrix(Product $product, ?int $warehouseId): array
    {
        $sizes = array_fill_keys(self::SIZES, null);
        $total = 0;
        $hasSized = false;

        foreach ($product->variants as $v) {
            $qty = $this->variantQty($v, $warehouseId);
            $total += $qty;
            if ($v->size && in_array($v->size, self::SIZES, true)) {
                $sizes[$v->size] = ($sizes[$v->size] ?? 0) + $qty;
                $hasSized = true;
            }
        }

        return ['sizes' => $sizes, 'total' => $total, 'hasSized' => $hasSized];
    }

    private function state(int $total, int $threshold): string
    {
        return match (true) {
            $total <= 0 => 'out',
            $total <= $threshold => 'low',
            default => 'in',
        };
    }

    public function selectProduct(int $id): void
    {
        $this->selectedId = $id;
        $this->drawerTab = 'overview';
    }

    public function closeDrawer(): void
    {
        $this->selectedId = null;
    }

    // --- Adjust ---

    public function openAdjust(?int $productId = null): void
    {
        $this->authorize('inventory.manage');
        $this->adjProductId = $productId ?? $this->selectedId;
        $this->adjWarehouse = (int) (Warehouse::default()?->id);
        $this->loadAdjQty();
        $this->showAdjust = true;
    }

    public function updatedAdjWarehouse(): void
    {
        $this->loadAdjQty();
    }

    public function updatedAdjProductId(): void
    {
        $this->loadAdjQty();
    }

    private function loadAdjQty(): void
    {
        $this->adjQty = [];
        if (! $this->adjProductId || ! $this->adjWarehouse) {
            return;
        }
        $product = Product::with('variants.stocks')->find($this->adjProductId);
        foreach ($product?->variants ?? [] as $v) {
            $this->adjQty[$v->id] = $this->variantQty($v, $this->adjWarehouse);
        }
    }

    public function saveAdjust(StockManager $stock): void
    {
        $this->authorize('inventory.manage');
        $this->validate(['adjWarehouse' => 'required|exists:warehouses,id', 'adjProductId' => 'required|exists:products,id']);

        $warehouse = Warehouse::findOrFail($this->adjWarehouse);
        foreach ($this->adjQty as $variantId => $qty) {
            $variant = ProductVariant::find($variantId);
            if ($variant) {
                $stock->adjust($variant, $warehouse, max(0, (int) $qty), 'Stock adjustment');
            }
        }

        $this->showAdjust = false;
        session()->flash('saved', 'Stock adjusted.');
    }

    // --- Transfer ---

    public function openTransfer(?int $productId = null): void
    {
        $this->authorize('inventory.manage');
        $this->reset(['trVariantId', 'trQty', 'trTo']);
        $this->trProductId = $productId ?? $this->selectedId;
        $this->trFrom = (int) (Warehouse::default()?->id);
        $this->showTransfer = true;
    }

    public function saveTransfer(StockManager $stock): void
    {
        $this->authorize('inventory.manage');
        $this->validate([
            'trVariantId' => 'required|exists:product_variants,id',
            'trFrom' => 'required|exists:warehouses,id',
            'trTo' => 'required|exists:warehouses,id|different:trFrom',
            'trQty' => 'required|integer|min:1',
        ]);

        $stock->transfer(
            ProductVariant::findOrFail($this->trVariantId),
            Warehouse::findOrFail($this->trFrom),
            Warehouse::findOrFail($this->trTo),
            (int) $this->trQty,
        );

        $this->showTransfer = false;
        session()->flash('saved', 'Stock transferred.');
    }

    // --- Import ---

    public function import(StockManager $stock)
    {
        $this->authorize('inventory.manage');
        $this->validate(['importFile' => 'required|file|mimes:csv,txt|max:5120']);

        $rows = array_map('str_getcsv', file($this->importFile->getRealPath()));
        $header = array_map(fn ($h) => strtolower(trim($h)), array_shift($rows));
        $default = Warehouse::default();
        $count = 0;

        DB::transaction(function () use ($rows, $header, $default, $stock, &$count) {
            foreach ($rows as $row) {
                $data = array_combine($header, array_pad($row, count($header), null));
                $variant = ProductVariant::where('sku', $data['sku'] ?? null)->first();
                $qty = (int) ($data['qty'] ?? $data['quantity'] ?? 0);
                if (! $variant || $qty <= 0) {
                    continue;
                }
                $wh = ! blank($data['warehouse'] ?? null)
                    ? (Warehouse::where('name', trim($data['warehouse']))->first() ?? $default)
                    : $default;
                $stock->stockIn($variant, $wh, $qty, 'CSV import');
                $count++;
            }
        });

        $this->reset(['importFile', 'showImport']);
        session()->flash('saved', "{$count} stock entries imported.");
    }

    public function kpis(): array
    {
        $variants = ProductVariant::query()->with('product')->withSum('stocks as stock_total', 'quantity')->get();

        $low = $variants->filter(fn ($v) => $this->state((int) ($v->stock_total ?? 0), $v->product->low_stock_threshold ?? 5) === 'low')->count();
        $out = $variants->filter(fn ($v) => (int) ($v->stock_total ?? 0) <= 0)->count();
        $value = $variants->sum(fn ($v) => (int) ($v->stock_total ?? 0) * (float) ($v->product->cost_price ?? 0));

        return [
            'products' => Product::count(),
            'units' => (int) DB::table('inventory_stocks')->where('company_id', Tenancy::id())->sum('quantity'),
            'low' => $low,
            'out' => $out,
            'value' => $value,
        ];
    }

    public function render()
    {
        $warehouseId = $this->warehouse ? (int) $this->warehouse : null;

        $all = Product::query()
            ->with(['category', 'brand', 'variants.stocks'])
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('sku', 'like', "%{$this->search}%")))
            ->when($this->category, fn ($q) => $q->where('category_id', $this->category))
            ->when($this->brand, fn ($q) => $q->where('brand_id', $this->brand))
            ->orderBy('name')
            ->get();

        $rows = $all->map(function (Product $p) use ($warehouseId) {
            $m = $this->matrix($p, $warehouseId);
            $state = $this->state($m['total'], $p->low_stock_threshold);

            return ['product' => $p, 'sizes' => $m['sizes'], 'total' => $m['total'], 'hasSized' => $m['hasSized'], 'state' => $state];
        });

        $tabCounts = [
            'all' => $rows->count(),
            'low' => $rows->where('state', 'low')->count(),
            'out' => $rows->where('state', 'out')->count(),
        ];

        if ($this->tab === 'low') {
            $rows = $rows->where('state', 'low')->values();
        } elseif ($this->tab === 'out') {
            $rows = $rows->where('state', 'out')->values();
        }

        $page = $this->getPage();
        $paginated = new LengthAwarePaginator(
            $rows->forPage($page, $this->perPage)->values(),
            $rows->count(),
            $this->perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        $selected = $this->selectedId ? Product::with(['category', 'brand', 'variants.stocks.warehouse'])->find($this->selectedId) : null;
        $movements = $selected
            ? StockMovement::with(['variant', 'warehouse', 'user'])
                ->whereIn('product_variant_id', $selected->variants->pluck('id'))
                ->latest()->limit(15)->get()
            : collect();

        return view('livewire.inventory.overview', [
            'rows' => $paginated,
            'sizeMatrix' => auth()->user()->company?->inventoryMode()->usesSizeMatrix() ?? true,
            'sizes' => self::SIZES,
            'tabCounts' => $tabCounts,
            'kpis' => $this->kpis(),
            'selected' => $selected,
            'selectedBreakdown' => $selected ? $this->buildBreakdown($selected) : null,
            'movements' => $movements,
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Inventory']);
    }

    /** Size + warehouse breakdown for the drawer. */
    private function buildBreakdown(Product $product): array
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $sizeRows = $product->variants->map(function (ProductVariant $v) use ($product) {
            $qty = (int) $v->stocks->sum('quantity');

            return ['label' => $v->label(), 'qty' => $qty, 'state' => $this->state($qty, $product->low_stock_threshold)];
        });

        $whRows = $warehouses->map(function (Warehouse $w) use ($product) {
            $sizes = array_fill_keys(self::SIZES, 0);
            $total = 0;
            foreach ($product->variants as $v) {
                $qty = (int) $v->stocks->where('warehouse_id', $w->id)->sum('quantity');
                $total += $qty;
                if ($v->size && isset($sizes[$v->size])) {
                    $sizes[$v->size] += $qty;
                }
            }

            return ['name' => $w->name, 'sizes' => $sizes, 'total' => $total];
        })->filter(fn ($r) => $r['total'] > 0)->values();

        return ['sizeRows' => $sizeRows, 'whRows' => $whRows, 'total' => (int) $product->variants->sum(fn ($v) => $v->stocks->sum('quantity'))];
    }
}
