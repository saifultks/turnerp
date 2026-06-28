<?php

namespace App\Livewire\Orders;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\B2bClient;
use App\Models\Customer;
use App\Models\InventoryStock;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\OrderInventory;
use App\Services\OrderNumberGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class OrderForm extends Component
{
    public ?Order $order = null;

    public bool $editing = false;

    public bool $b2bMode = false;

    // Customer
    public string $customerSearch = '';

    public ?int $customer_id = null;

    public bool $newCustomer = false;

    // Shipping
    public string $shipping_name = '';

    public string $shipping_phone = '';

    public string $shipping_address = '';

    public string $shipping_city = '';

    public string $source = 'manual';

    public ?int $b2b_client_id = null;

    public string $discount = '0';

    public string $shipping_charge = '0';

    public string $advance_paid = '0';

    public string $notes = '';

    // Product picker
    public string $productSearch = '';

    public ?int $variantPickerProductId = null;

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public function mount(?Order $order = null): void
    {
        $this->b2bMode = request()->routeIs('b2b.*');

        if ($order && $order->exists) {
            $this->authorize($this->b2bMode ? 'b2b.manage' : 'orders.update');
            $this->editing = true;
            $this->order = $order->load('items', 'customer');
            $this->customer_id = $order->customer_id;
            $this->shipping_name = $order->shipping_name ?? '';
            $this->shipping_phone = $order->shipping_phone ?? '';
            $this->shipping_address = $order->shipping_address ?? '';
            $this->shipping_city = $order->shipping_city ?? '';
            $this->notes = $order->notes ?? '';
            $this->source = $order->source->value;
            $this->b2b_client_id = $order->b2b_client_id;
            $this->discount = (string) $order->discount;
            $this->shipping_charge = (string) $order->shipping_charge;
            $this->advance_paid = (string) $order->advance_paid;
            $this->items = $order->items->map(fn ($i) => [
                'variant_id' => $i->product_variant_id,
                'product_name' => $i->product_name,
                'sku' => $i->sku,
                'color' => $i->color,
                'size' => $i->size,
                'quantity' => $i->quantity,
                'unit_price' => (string) $i->unit_price,
                'cost_price' => (string) $i->cost_price,
            ])->all();
        } else {
            $this->authorize($this->b2bMode ? 'b2b.manage' : 'orders.create');
        }
    }

    // ---- Customer search ----

    #[Computed]
    public function customerResults()
    {
        $q = trim($this->customerSearch);
        if ($this->customer_id || strlen($q) < 2) {
            return collect();
        }

        return Customer::query()
            ->where(fn ($w) => $w->where('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
            ->limit(6)->get();
    }

    public function selectCustomer(int $id): void
    {
        $c = Customer::findOrFail($id);
        $this->customer_id = $c->id;
        $this->newCustomer = false;
        $this->shipping_name = $c->name ?? '';
        $this->shipping_phone = $c->phone ?? '';
        $this->shipping_address = $c->address ?? '';
        $this->shipping_city = $c->city ?? '';
        $this->customerSearch = '';
    }

    public function startNewCustomer(): void
    {
        $this->customer_id = null;
        $this->newCustomer = true;
        $this->reset(['shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city']);
        // Prefill phone if the search looked like a number.
        if (preg_match('/^[0-9+\-\s]{5,}$/', trim($this->customerSearch))) {
            $this->shipping_phone = trim($this->customerSearch);
        } else {
            $this->shipping_name = trim($this->customerSearch);
        }
        $this->customerSearch = '';
    }

    public function clearCustomer(): void
    {
        $this->customer_id = null;
        $this->newCustomer = false;
        $this->reset(['shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city']);
    }

    public function updatedB2bClientId($value): void
    {
        if ($value && ($client = B2bClient::find($value))) {
            $this->shipping_name = $client->company_name;
            $this->shipping_phone = $client->phone ?? '';
        }
    }

    // ---- Product search + variant picker ----

    #[Computed]
    public function productResults()
    {
        $q = trim($this->productSearch);
        if (strlen($q) < 2) {
            return collect();
        }

        return Product::query()->with('variants')
            ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"))
            ->where('status', 'active')->limit(8)->get();
    }

    public function pickProduct(int $productId): void
    {
        $product = Product::with('variants')->findOrFail($productId);
        $variants = $product->variants;

        if ($variants->count() <= 1) {
            $variant = $variants->first();
            if ($variant) {
                $this->addVariantLine($variant);
            }
            $this->productSearch = '';

            return;
        }

        // Multiple variations → let the user choose in a popup.
        $this->variantPickerProductId = $productId;
    }

    public function chooseVariant(int $variantId): void
    {
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        $this->addVariantLine($variant);
        $this->variantPickerProductId = null;
        $this->productSearch = '';
    }

    private function addVariantLine(ProductVariant $variant): void
    {
        $variant->loadMissing('product');

        // If the same variant is already a line, just bump the quantity.
        foreach ($this->items as $i => $item) {
            if (($item['variant_id'] ?? null) == $variant->id) {
                $this->items[$i]['quantity'] = (int) $this->items[$i]['quantity'] + 1;

                return;
            }
        }

        $this->items[] = [
            'variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'sku' => $variant->sku,
            'color' => $variant->color,
            'size' => $variant->size,
            'quantity' => 1,
            'unit_price' => (string) $variant->effectivePrice(),
            'cost_price' => (string) ($variant->product->cost_price ?? 0),
        ];
    }

    /** Add a blank line for a custom (non-catalogue) item. */
    public function addItem(): void
    {
        $this->items[] = [
            'variant_id' => '', 'product_name' => '', 'sku' => '', 'color' => '', 'size' => '',
            'quantity' => 1, 'unit_price' => '0', 'cost_price' => '0',
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function getSubtotalProperty(): float
    {
        return collect($this->items)->sum(fn ($i) => (float) ($i['quantity'] ?? 0) * (float) ($i['unit_price'] ?? 0));
    }

    public function getTotalProperty(): float
    {
        return $this->subtotal - (float) $this->discount + (float) $this->shipping_charge;
    }

    protected function rules(): array
    {
        return [
            'shipping_name' => 'required|string|max:255',
            'shipping_phone' => 'required|string|max:40',
            'shipping_address' => 'nullable|string|max:255',
            'shipping_city' => 'nullable|string|max:120',
            'source' => 'required|string',
            'b2b_client_id' => $this->b2bMode ? 'required|exists:b2b_clients,id' : 'nullable|exists:b2b_clients,id',
            'discount' => 'numeric|min:0',
            'shipping_charge' => 'numeric|min:0',
            'advance_paid' => 'numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ];
    }

    /**
     * Block selling more than is in stock. For catalogue lines we compare the
     * total requested per variant against on-hand stock in the default
     * warehouse. When editing, the order's own already-committed quantity is
     * added back (it will be released before the new quantity is committed).
     *
     * @throws ValidationException
     */
    protected function ensureStockAvailable(): void
    {
        $warehouse = Warehouse::default();
        if (! $warehouse) {
            return;
        }

        // Quantities this order already holds in stock (edit case).
        $committed = [];
        if ($this->editing && $this->order?->stock_committed) {
            foreach ($this->order->items as $it) {
                if ($it->product_variant_id) {
                    $committed[$it->product_variant_id] = ($committed[$it->product_variant_id] ?? 0) + (float) $it->quantity;
                }
            }
        }

        // Total requested per variant, keeping the line indexes for messaging.
        $requested = [];
        foreach ($this->items as $idx => $line) {
            $vid = ($line['variant_id'] ?? null) ?: null;
            if (! $vid) {
                continue;
            }
            $requested[$vid]['qty'] = ($requested[$vid]['qty'] ?? 0) + (float) ($line['quantity'] ?? 0);
            $requested[$vid]['lines'][] = $idx;
        }

        $errors = [];
        foreach ($requested as $vid => $info) {
            $available = (float) (InventoryStock::where('product_variant_id', $vid)
                ->where('warehouse_id', $warehouse->id)->value('quantity') ?? 0);
            $available += $committed[$vid] ?? 0;

            if (round($info['qty'], 3) > round($available, 3)) {
                $name = ProductVariant::with('product')->find($vid)?->product?->name ?? 'this item';
                $shown = rtrim(rtrim(number_format($available, 3, '.', ''), '0'), '.');
                foreach ($info['lines'] as $idx) {
                    $errors["items.{$idx}.quantity"] = "Only {$shown} in stock for {$name}.";
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function save(OrderNumberGenerator $numbers, OrderInventory $inventory)
    {
        $this->validate();
        $this->ensureStockAvailable();

        DB::transaction(function () use ($numbers, $inventory) {
            $customer = $this->customer_id
                ? Customer::find($this->customer_id)
                : Customer::firstOrCreate(
                    ['phone' => $this->shipping_phone],
                    ['name' => $this->shipping_name, 'city' => $this->shipping_city,
                        'address' => $this->shipping_address, 'source' => $this->source]
                );

            if ($this->editing) {
                $order = $this->order;
                $inventory->release($order);   // return the previously committed stock
                $order->items()->delete();
            } else {
                $order = new Order;
                $order->order_number = $numbers->next();
                $order->status = $this->b2bMode ? OrderStatus::OrderPlaced : OrderStatus::Pending;
            }

            $order->fill([
                'customer_id' => $customer?->id,
                'b2b_client_id' => $this->b2b_client_id ?: null,
                'source' => $this->b2b_client_id ? OrderSource::B2BPortal->value : $this->source,
                'shipping_name' => $this->shipping_name,
                'shipping_phone' => $this->shipping_phone,
                'shipping_address' => $this->shipping_address,
                'shipping_city' => $this->shipping_city,
                'discount' => $this->discount,
                'shipping_charge' => $this->shipping_charge,
                'advance_paid' => $this->advance_paid,
                'notes' => $this->notes,
            ]);
            $order->save();

            foreach ($this->items as $item) {
                $lineTotal = (float) $item['quantity'] * (float) $item['unit_price'];
                $order->items()->create([
                    'product_variant_id' => ($item['variant_id'] ?? null) ?: null,
                    'product_name' => $item['product_name'],
                    'sku' => $item['sku'] ?: null,
                    'color' => $item['color'] ?: null,
                    'size' => $item['size'] ?: null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $item['cost_price'] ?? 0,
                    'line_total' => $lineTotal,
                ]);
            }

            $order->recalculateTotals();
            $order->save();

            // Deduct stock at entry. Throws (and rolls back) if any line is short.
            $inventory->commit($order);

            if (! $this->editing) {
                $order->statusHistories()->create([
                    'user_id' => auth()->id(),
                    'to_status' => $order->status,
                    'note' => 'Order created.',
                ]);
            }
        });

        session()->flash('saved', $this->editing ? 'Order updated.' : 'Order created.');

        return $this->redirect($this->b2bMode ? route('b2b.orders') : route('orders.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.orders.order-form', [
            'sources' => OrderSource::options(),
            'b2bClients' => B2bClient::orderBy('company_name')->pluck('company_name', 'id'),
            'variantPickerProduct' => $this->variantPickerProductId
                ? Product::with('variants')->find($this->variantPickerProductId)
                : null,
        ])->layout('components.layouts.app', [
            'title' => $this->editing ? 'Edit Order' : 'New Order',
        ]);
    }
}
