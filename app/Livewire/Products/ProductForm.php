<?php

namespace App\Livewire\Products;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\StockManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProductForm extends Component
{
    use WithFileUploads;

    public ?Product $product = null;

    public bool $editing = false;

    public string $name = '';

    public ?string $sku = null;

    public string $unit = 'Pcs';

    public string $type = 'physical';

    public string $category = '';

    public string $brand = '';

    public ?string $description = null;

    public string $cost_price = '0';

    public string $selling_price = '0';

    public string $low_stock_threshold = '5';

    public string $status = 'active';

    public $image = null;

    public ?string $existingImage = null;

    public ?int $warehouseId = null;

    public bool $sizeMatrix = true;

    /** @var array<int, array<string, mixed>> */
    public array $variants = [];

    public function mount(?Product $product = null): void
    {
        $this->warehouseId = Warehouse::default()?->id;
        $this->sizeMatrix = auth()->user()->company?->inventoryMode()->usesSizeMatrix() ?? true;

        if ($product && $product->exists) {
            $this->authorize('products.manage');
            $this->editing = true;
            $this->product = $product->load('variants.stocks', 'category', 'brand');
            $this->name = $product->name ?? '';
            $this->sku = $product->sku ?? '';
            $this->unit = $product->unit ?? '';
            $this->type = $product->type ?? '';
            $this->description = $product->description ?? '';
            $this->status = $product->status instanceof ProductStatus ? $product->status->value : ($product->status ?? 'active');
            $this->cost_price = (string) $product->cost_price;
            $this->selling_price = (string) $product->selling_price;
            $this->low_stock_threshold = (string) $product->low_stock_threshold;
            $this->category = $product->category?->name ?? '';
            $this->brand = $product->brand?->name ?? '';
            $this->existingImage = $product->image_path;
            $this->variants = $product->variants->map(fn ($v) => [
                'id' => $v->id,
                'color' => $v->color,
                'size' => $v->size,
                'sku' => $v->sku,
                'barcode' => $v->barcode,
                'price' => $v->price !== null ? (string) $v->price : '',
                'qty' => (string) ($this->warehouseId ? (int) $v->stocks->where('warehouse_id', $this->warehouseId)->sum('quantity') : $v->totalStock()),
            ])->all();
        } else {
            $this->authorize('products.manage');
            $this->addVariant();
        }
    }

    public function addVariant(): void
    {
        $this->variants[] = ['id' => null, 'color' => '', 'size' => '', 'sku' => '', 'barcode' => '', 'price' => '', 'qty' => '0'];
    }

    public function removeVariant(int $index): void
    {
        unset($this->variants[$index]);
        $this->variants = array_values($this->variants);
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'unit' => 'required|string|max:40',
            'type' => 'required|string|max:40',
            'category' => 'nullable|string|max:120',
            'brand' => 'nullable|string|max:120',
            'description' => 'nullable|string',
            'cost_price' => 'numeric|min:0',
            'selling_price' => 'numeric|min:0',
            'low_stock_threshold' => 'integer|min:0',
            'status' => 'required|string',
            'image' => 'nullable|image|max:2048',
            'warehouseId' => 'nullable|exists:warehouses,id',
            'variants' => 'array',
            'variants.*.size' => 'nullable|string|max:40',
            'variants.*.color' => 'nullable|string|max:40',
            'variants.*.sku' => 'nullable|string|max:100',
            'variants.*.qty' => 'nullable|integer|min:0',
        ];
    }

    public function save(StockManager $stock)
    {
        $this->validate();

        DB::transaction(function () use ($stock) {
            $categoryId = $this->category
                ? Category::firstOrCreate(['name' => trim($this->category)])->id
                : null;
            $brandId = $this->brand
                ? Brand::firstOrCreate(['name' => trim($this->brand)])->id
                : null;

            $warehouse = $this->warehouseId ? Warehouse::find($this->warehouseId) : Warehouse::default();

            $product = $this->product ?? new Product;
            $product->fill([
                'name' => $this->name,
                'sku' => $this->sku ?: null,
                'unit' => $this->unit,
                'type' => $this->type,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'description' => $this->description,
                'cost_price' => $this->cost_price,
                'selling_price' => $this->selling_price,
                'low_stock_threshold' => $this->low_stock_threshold,
                'status' => $this->status,
            ]);

            if ($this->image) {
                if ($product->image_path) {
                    Storage::disk('public')->delete($product->image_path);
                }
                $product->image_path = $this->image->store('products', 'public');
            }

            $product->save();

            // Sync variants: update existing, create new, delete removed.
            $keepIds = [];
            foreach ($this->variants as $v) {
                if ($this->sizeMatrix && blank($v['color']) && blank($v['size']) && blank($v['sku'])) {
                    continue;
                }
                $variant = $product->variants()->updateOrCreate(
                    ['id' => $v['id']],
                    [
                        'color' => $v['color'] ?: null,
                        'size' => $v['size'] ?: null,
                        'sku' => $v['sku'] ?: null,
                        'barcode' => $v['barcode'] ?: null,
                        'price' => $v['price'] !== '' ? $v['price'] : null,
                    ]
                );
                $keepIds[] = $variant->id;

                // Set opening / on-hand stock at the selected warehouse when a quantity is given.
                if ($warehouse && isset($v['qty']) && $v['qty'] !== '' && $v['qty'] !== null) {
                    $target = (int) $v['qty'];
                    $current = (int) $variant->stocks()->where('warehouse_id', $warehouse->id)->sum('quantity');
                    if ($target !== $current) {
                        $stock->adjust($variant, $warehouse, $target, $this->editing ? 'Updated via product form' : 'Opening stock');
                    }
                }
            }
            $product->variants()->whereNotIn('id', $keepIds)->delete();
        });

        session()->flash('saved', $this->editing ? 'Product updated.' : 'Product created.');

        return $this->redirect(route('products.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.products.product-form', [
            'statuses' => ProductStatus::options(),
            'categoryList' => Category::orderBy('name')->pluck('name'),
            'brandList' => Brand::orderBy('name')->pluck('name'),
            'unitList' => Unit::orderBy('name')->pluck('name'),
            'warehouseList' => Warehouse::orderBy('name')->get(['id', 'name']),
        ])->layout('components.layouts.app', ['title' => $this->editing ? 'Edit Product' : 'New Product']);
    }
}
