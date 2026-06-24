<?php

namespace App\Livewire\Products;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $brand = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $stockStatus = '';

    #[Url]
    public ?string $minPrice = null;

    #[Url]
    public ?string $maxPrice = null;

    #[Url]
    public string $type = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public int $perPage = 10;

    public bool $showFilters = true;

    /** @var array<int> */
    public array $selected = [];

    public bool $selectAll = false;

    public ?int $quickViewId = null;

    public $importFile = null;

    public bool $showImport = false;

    public function mount(): void
    {
        $this->authorize('products.view');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'category', 'brand', 'status', 'stockStatus', 'minPrice', 'maxPrice', 'type', 'dateFrom', 'dateTo', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'category', 'brand', 'status', 'stockStatus', 'minPrice', 'maxPrice', 'type', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    protected function baseQuery()
    {
        return Product::query()
            ->with(['category', 'brand'])
            ->withCount('variants')
            ->withSum('stocks as stock_total', 'quantity')
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('sku', 'like', "%{$this->search}%")))
            ->when($this->category, fn ($q) => $q->where('category_id', $this->category))
            ->when($this->brand, fn ($q) => $q->where('brand_id', $this->brand))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->minPrice !== null && $this->minPrice !== '', fn ($q) => $q->where('selling_price', '>=', $this->minPrice))
            ->when($this->maxPrice !== null && $this->maxPrice !== '', fn ($q) => $q->where('selling_price', '<=', $this->maxPrice))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo));
    }

    /** Apply stock-status filter to a collection (computed, not a DB column). */
    protected function filterByStock($products)
    {
        if (! $this->stockStatus) {
            return $products;
        }

        return $products->filter(fn ($p) => $p->stockState((int) ($p->stock_total ?? 0)) === $this->stockStatus)->values();
    }

    public function kpis(): array
    {
        $rows = Product::query()->withSum('stocks as stock_total', 'quantity')->get(['id', 'status', 'low_stock_threshold']);
        $total = $rows->count();

        return [
            'total' => $total,
            'active' => $rows->where('status', ProductStatus::Active)->count(),
            'low' => $rows->filter(fn ($p) => $p->stockState((int) ($p->stock_total ?? 0)) === 'low')->count(),
            'out' => $rows->filter(fn ($p) => $p->stockState((int) ($p->stock_total ?? 0)) === 'out')->count(),
            'categories' => Category::count(),
        ];
    }

    public function quickView(int $id): void
    {
        $this->quickViewId = $id;
    }

    public function closeQuickView(): void
    {
        $this->quickViewId = null;
    }

    public function updatedSelectAll($value): void
    {
        $this->selected = $value ? $this->baseQuery()->pluck('id')->map(fn ($id) => (int) $id)->all() : [];
    }

    public function deleteSelected(): void
    {
        $this->authorize('products.manage');
        Product::whereIn('id', $this->selected)->delete();
        $count = count($this->selected);
        $this->selected = [];
        $this->selectAll = false;
        session()->flash('saved', "{$count} products deleted.");
    }

    public function export()
    {
        $products = $this->baseQuery()->get();

        return response()->streamDownload(function () use ($products) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Name', 'SKU', 'Category', 'Brand', 'Unit', 'Type', 'Cost Price', 'Selling Price', 'Stock', 'Status']);
            foreach ($products as $p) {
                fputcsv($h, [$p->name, $p->sku, $p->category?->name, $p->brand?->name, $p->unit, $p->type, $p->cost_price, $p->selling_price, (int) ($p->stock_total ?? 0), $p->status->value]);
            }
            fclose($h);
        }, 'products-'.now()->format('Ymd-His').'.csv');
    }

    public function import()
    {
        $this->authorize('products.manage');
        $this->validate(['importFile' => 'required|file|mimes:csv,txt|max:5120']);

        $rows = array_map('str_getcsv', file($this->importFile->getRealPath()));
        $header = array_map(fn ($h) => strtolower(trim($h)), array_shift($rows));
        $imported = 0;

        DB::transaction(function () use ($rows, $header, &$imported) {
            foreach ($rows as $row) {
                if (count(array_filter($row)) === 0) {
                    continue;
                }
                $data = array_combine($header, array_pad($row, count($header), null));
                if (blank($data['name'] ?? null)) {
                    continue;
                }

                Product::create([
                    'name' => $data['name'],
                    'sku' => $data['sku'] ?: null,
                    'unit' => $data['unit'] ?: 'Pcs',
                    'type' => $data['type'] ?: 'physical',
                    'category_id' => ! blank($data['category'] ?? null) ? Category::firstOrCreate(['name' => trim($data['category'])])->id : null,
                    'brand_id' => ! blank($data['brand'] ?? null) ? Brand::firstOrCreate(['name' => trim($data['brand'])])->id : null,
                    'cost_price' => (float) ($data['cost price'] ?? $data['cost_price'] ?? 0),
                    'selling_price' => (float) ($data['selling price'] ?? $data['selling_price'] ?? 0),
                    'status' => 'active',
                ]);
                $imported++;
            }
        });

        $this->reset(['importFile', 'showImport']);
        session()->flash('saved', "{$imported} products imported.");
    }

    public function render()
    {
        $paginator = $this->baseQuery()->latest()->paginate($this->perPage);

        // Stock-status filter is computed in PHP; apply to the current page.
        if ($this->stockStatus) {
            $paginator->setCollection($this->filterByStock($paginator->getCollection()));
        }

        $quickViewProduct = $this->quickViewId
            ? Product::with(['category', 'brand', 'variants.stocks'])->find($this->quickViewId)
            : null;

        return view('livewire.products.index', [
            'products' => $paginator,
            'quickViewProduct' => $quickViewProduct,
            'kpis' => $this->kpis(),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'statuses' => ProductStatus::options(),
        ])->layout('components.layouts.app', ['title' => 'Products']);
    }
}
