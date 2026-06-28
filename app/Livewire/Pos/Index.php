<?php

namespace App\Livewire\Pos;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\Warehouse;
use App\Services\OrderNumberGenerator;
use App\Services\StockManager;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public ?int $warehouseId = null;

    // Catalogue browsing
    public string $tab = 'featured';      // featured | category | brands

    public ?int $categoryFilter = null;

    public ?int $brandFilter = null;

    public string $search = '';

    // Customer
    public string $customerSearch = '';

    public ?int $customer_id = null;

    public string $walkinName = '';

    public string $walkinPhone = '';

    public bool $showAddCustomer = false;

    public string $newName = '';

    public string $newPhone = '';

    public ?string $newEmail = null;

    public ?string $newAddress = null;

    // Cart
    /** @var array<int, array<string, mixed>> */
    public array $cart = [];

    public string $discount = '0';

    // Payment
    public bool $showMultiPay = false;

    public string $payCash = '0';

    public string $payCard = '0';

    // Expense
    public bool $showExpense = false;

    public string $expCategory = '';

    public string $expAmount = '';

    public string $expMethod = 'cash';

    // Variation picker
    public ?int $variantPickerProductId = null;

    // Panels
    public bool $showRecent = false;

    public bool $showHeld = false;

    /** Held/suspended sales for this counter session. */
    public array $holds = [];

    public ?int $lastOrderId = null;

    public function mount(): void
    {
        $this->authorize('orders.create');
        $this->warehouseId = Warehouse::default()?->id;
    }

    // ---- Catalogue ----

    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->withCount('products')->get();
    }

    #[Computed]
    public function brands()
    {
        return Brand::orderBy('name')->withCount('products')->get();
    }

    #[Computed]
    public function tiles()
    {
        return Product::query()
            ->where('status', 'active')
            ->when($this->categoryFilter, fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->brandFilter, fn ($q) => $q->where('brand_id', $this->brandFilter))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")
                ->orWhere('sku', 'like', "%{$this->search}%")
                ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', "%{$this->search}%"))))
            ->withCount('variants')
            ->withSum('stocks as stock_total', 'quantity')
            ->orderBy('name')
            ->limit(60)->get();
    }

    /** Variants of the product currently shown in the picker. */
    #[Computed]
    public function pickerVariants()
    {
        if (! $this->variantPickerProductId) {
            return collect();
        }

        return ProductVariant::query()
            ->where('product_id', $this->variantPickerProductId)
            ->with('product')
            ->withSum('stocks as stock_total', 'quantity')
            ->get();
    }

    public function setCategory(?int $id): void
    {
        $this->categoryFilter = $id;
        $this->brandFilter = null;
    }

    public function setBrand(?int $id): void
    {
        $this->brandFilter = $id;
        $this->categoryFilter = null;
    }

    public function clearFilters(): void
    {
        $this->reset(['categoryFilter', 'brandFilter', 'search']);
    }

    // ---- Customer ----

    #[Computed]
    public function customerResults()
    {
        $q = trim($this->customerSearch);
        if ($this->customer_id || strlen($q) < 2) {
            return collect();
        }

        return Customer::query()->where(fn ($w) => $w->where('phone', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))->limit(6)->get();
    }

    public function selectCustomer(int $id): void
    {
        $c = Customer::findOrFail($id);
        $this->customer_id = $c->id;
        $this->walkinName = $c->name ?? '';
        $this->walkinPhone = $c->phone ?? '';
        $this->customerSearch = '';
    }

    public function clearCustomer(): void
    {
        $this->reset(['customer_id', 'walkinName', 'walkinPhone', 'customerSearch']);
    }

    public function saveCustomer(): void
    {
        $data = $this->validate([
            'newName'    => 'required|string|max:160',
            'newPhone'   => 'required|string|max:40',
            'newEmail'   => 'nullable|email|max:160',
            'newAddress' => 'nullable|string|max:500',
        ]);
        $c = Customer::firstOrCreate(
            ['phone' => $data['newPhone']],
            ['name' => $data['newName'], 'email' => $data['newEmail'], 'address' => $data['newAddress'], 'source' => 'pos']
        );
        $this->selectCustomer($c->id);
        $this->reset(['newName', 'newPhone', 'newEmail', 'newAddress']);
        $this->showAddCustomer = false;
    }

    // ---- Cart ----

    public function addVariant(int $variantId): void
    {
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        foreach ($this->cart as $i => $line) {
            if (($line['variant_id'] ?? null) == $variantId) {
                $this->cart[$i]['quantity']++;

                return;
            }
        }
        $this->cart[] = [
            'variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'sku' => $variant->sku,
            'label' => $variant->label(),
            'color' => $variant->color,
            'size' => $variant->size,
            'quantity' => 1,
            'unit_price' => (float) $variant->effectivePrice(),
            'cost_price' => (float) ($variant->product->cost_price ?? 0),
        ];
    }

    /**
     * Tap on a product tile: add directly if it has a single variant,
     * otherwise open the variation picker.
     */
    public function pickProduct(int $productId): void
    {
        $variants = ProductVariant::where('product_id', $productId)->get(['id']);
        if ($variants->count() <= 1) {
            if ($variants->isNotEmpty()) {
                $this->addVariant($variants->first()->id);
            }

            return;
        }
        $this->variantPickerProductId = $productId;
    }

    public function chooseVariant(int $variantId): void
    {
        $this->addVariant($variantId);
        $this->variantPickerProductId = null;
    }

    public function incQty(int $i): void
    {
        $this->cart[$i]['quantity']++;
    }

    public function decQty(int $i): void
    {
        if (($this->cart[$i]['quantity'] ?? 1) > 1) {
            $this->cart[$i]['quantity']--;
        } else {
            $this->removeLine($i);
        }
    }

    public function removeLine(int $i): void
    {
        unset($this->cart[$i]);
        $this->cart = array_values($this->cart);
    }

    public function cancelSale(): void
    {
        $this->reset(['cart', 'customer_id', 'walkinName', 'walkinPhone', 'discount', 'customerSearch']);
    }

    public function getSubtotalProperty(): float
    {
        return collect($this->cart)->sum(fn ($l) => (float) $l['quantity'] * (float) $l['unit_price']);
    }

    public function getTotalProperty(): float
    {
        return max(0, $this->subtotal - (float) $this->discount);
    }

    // ---- Hold / suspend / draft / quotation ----

    public function hold(string $type): void
    {
        if (empty($this->cart)) {
            return;
        }
        $this->holds[] = [
            'type' => $type,
            'time' => now()->format('M j, h:i A'),
            'cart' => $this->cart,
            'customer_id' => $this->customer_id,
            'walkinName' => $this->walkinName,
            'walkinPhone' => $this->walkinPhone,
            'discount' => $this->discount,
            'count' => count($this->cart),
        ];
        $this->cancelSale();
        session()->flash('pos', ucfirst($type).' saved.');
    }

    public function resumeHold(int $index): void
    {
        if (! isset($this->holds[$index])) {
            return;
        }
        $h = $this->holds[$index];
        $this->cart = $h['cart'];
        $this->customer_id = $h['customer_id'];
        $this->walkinName = $h['walkinName'];
        $this->walkinPhone = $h['walkinPhone'];
        $this->discount = $h['discount'];
        unset($this->holds[$index]);
        $this->holds = array_values($this->holds);
        $this->showHeld = false;
    }

    public function deleteHold(int $index): void
    {
        unset($this->holds[$index]);
        $this->holds = array_values($this->holds);
    }

    // ---- Expense ----

    public function saveExpense(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'expCategory' => 'required|string|max:120',
            'expAmount' => 'required|numeric|min:0.01',
            'expMethod' => 'required|string',
        ]);
        Transaction::create([
            'txn_no' => Transaction::nextNumber(),
            'type' => 'expense',
            'category' => $data['expCategory'],
            'amount' => $data['expAmount'],
            'payment_method' => $data['expMethod'],
            'status' => 'completed',
            'description' => 'POS expense',
            'transaction_date' => now(),
            'user_id' => auth()->id(),
        ]);
        $this->reset(['expCategory', 'expAmount']);
        $this->expMethod = 'cash';
        $this->showExpense = false;
        session()->flash('pos', 'Expense recorded.');
    }

    // ---- Checkout ----

    public function checkout(string $method, OrderNumberGenerator $numbers, StockManager $stock)
    {
        $this->authorize('orders.create');
        if (empty($this->cart)) {
            $this->addError('cart', 'Cart is empty.');

            return null;
        }

        if ($method === 'multiple') {
            $paid = (float) $this->payCash + (float) $this->payCard;
            if (round($paid, 2) < round($this->total, 2)) {
                $this->addError('payCash', 'Cash + Card must cover the total.');

                return null;
            }
        }

        $credit = $method === 'credit';

        DB::transaction(function () use ($numbers, $stock, $method, $credit) {
            $customer = $this->customer_id
                ? Customer::find($this->customer_id)
                : ($this->walkinPhone ? Customer::firstOrCreate(['phone' => $this->walkinPhone], ['name' => $this->walkinName ?: 'Walk-in', 'source' => 'pos']) : null);

            $order = new Order;
            $order->order_number = $numbers->next();
            $order->status = OrderStatus::Delivered;
            $order->fill([
                'customer_id' => $customer?->id,
                'source' => OrderSource::Pos->value,
                'shipping_name' => $customer?->name ?? ($this->walkinName ?: 'Walk-in'),
                'shipping_phone' => $customer?->phone ?? $this->walkinPhone,
                'discount' => $this->discount,
                'shipping_charge' => 0,
                'payment_method' => $method === 'multiple' ? 'multiple' : ($method === 'card' ? 'card' : ($credit ? 'cod' : 'cash')),
                'delivery_date' => now()->toDateString(),
            ]);
            $order->save();

            $warehouse = Warehouse::find($this->warehouseId) ?? Warehouse::default();
            foreach ($this->cart as $line) {
                $order->items()->create([
                    'product_variant_id' => $line['variant_id'] ?: null,
                    'product_name' => $line['product_name'],
                    'sku' => $line['sku'] ?? null,
                    'color' => $line['color'] ?? null,
                    'size' => $line['size'] ?? null,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'cost_price' => $line['cost_price'] ?? 0,
                    'line_total' => (float) $line['quantity'] * (float) $line['unit_price'],
                ]);
                if ($warehouse && $line['variant_id'] && ($v = ProductVariant::find($line['variant_id']))) {
                    $stock->stockOut($v, $warehouse, (float) $line['quantity'], 'POS '.$order->order_number);
                }
            }

            $order->recalculateTotals();
            $order->final_collected_amount = $credit ? 0 : $order->total;
            $order->stock_committed = true;   // POS deducts stock immediately above
            $order->save();

            $order->statusHistories()->create(['user_id' => auth()->id(), 'to_status' => OrderStatus::Delivered, 'note' => 'POS sale ('.$method.').']);
            $this->lastOrderId = $order->id;
        });

        $this->reset(['cart', 'customer_id', 'walkinName', 'walkinPhone', 'customerSearch', 'discount', 'payCash', 'payCard', 'showMultiPay']);
        session()->flash('pos', 'Sale completed ('.$method.').');

        return null;
    }

    public function render()
    {
        return view('livewire.pos.index', [
            'recent' => Order::where('source', OrderSource::Pos->value)->with('customer')->latest()->limit(15)->get(),
            'holds' => $this->holds,
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.pos', ['title' => 'POS']);
    }
}
