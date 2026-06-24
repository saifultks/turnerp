<?php

namespace App\Livewire\Purchases;

use App\Enums\StockMovementType;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\StockMovement;
use App\Models\Vendor;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithFileUploads, WithPagination;

    // Filters
    public string $search = '';
    public string $statusFilter = '';
    public string $vendorFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';

    // Create / Edit form
    public bool $showCreate = false;
    public ?int $editId = null;
    public string $formVendorId = '';
    public string $formWarehouseId = '';
    public string $formDate = '';
    public string $formNotes = '';
    public array $formItems = [];
    public string $formDiscount = '0';
    public string $formTax = '0';
    public string $formShipping = '0';
    public float $formSubtotal = 0;
    public float $formTotal = 0;

    // View drawer
    public bool $showView = false;
    public ?int $viewId = null;

    // Payment modal
    public bool $showPayment = false;
    public ?int $paymentPurchaseId = null;
    public string $paymentAmount = '';
    public string $paymentMethod = 'cash';
    public string $paymentRef = '';
    public $paymentProof = null;
    public string $paymentNotes = '';
    public string $paymentDate = '';

    public function mount(): void
    {
        $this->formDate = now()->toDateString();
        $this->paymentDate = now()->toDateString();
        $this->formItems = [$this->blankItem()];
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatusFilter(): void { $this->resetPage(); }
    public function updatedVendorFilter(): void { $this->resetPage(); }

    // ── Computed ──────────────────────────────────────────────────────────────

    #[Computed]
    public function purchases()
    {
        return Purchase::query()
            ->with(['vendor', 'warehouse'])
            ->withCount('items')
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('purchase_number', 'like', "%{$this->search}%")
                    ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%{$this->search}%"));
            }))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->vendorFilter, fn ($q) => $q->where('vendor_id', $this->vendorFilter))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('purchase_date', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('purchase_date', '<=', $this->dateTo))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(20);
    }

    #[Computed]
    public function kpis(): array
    {
        return [
            'total' => Purchase::query()->count(),
            'total_amount' => Purchase::query()->sum('total'),
            'total_paid' => Purchase::query()->sum('paid'),
            'total_due' => Purchase::query()->sum('due'),
        ];
    }

    #[Computed]
    public function vendors()
    {
        return Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function warehouses()
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function products()
    {
        return Product::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'cost_price']);
    }

    // ── Create / Edit ─────────────────────────────────────────────────────────

    public function openCreate(): void
    {
        $this->resetCreateForm();
        $this->showCreate = true;
    }

    public function openEdit(int $id): void
    {
        $purchase = Purchase::with('items')->findOrFail($id);
        $this->editId = $id;
        $this->formVendorId = (string) $purchase->vendor_id;
        $this->formWarehouseId = (string) $purchase->warehouse_id;
        $this->formDate = $purchase->purchase_date->toDateString();
        $this->formNotes = $purchase->notes ?? '';
        $this->formDiscount = (string) $purchase->discount;
        $this->formTax = (string) $purchase->tax;
        $this->formShipping = (string) $purchase->shipping_cost;

        $this->formItems = $purchase->items->map(function ($item) {
            $variants = ProductVariant::where('product_id', $item->product_id)->where('is_active', true)
                ->get()->map(fn ($v) => ['id' => $v->id, 'label' => $v->label()])->toArray();

            return [
                'product_id' => (string) $item->product_id,
                'variant_id' => (string) ($item->product_variant_id ?? ''),
                'qty' => (float) $item->qty_ordered,
                'unit_cost' => (float) $item->unit_cost,
                'total' => (float) $item->total,
                'variants' => $variants,
            ];
        })->toArray();

        $this->recalculate();
        $this->showView = false;
        $this->showCreate = true;
    }

    public function addItem(): void
    {
        $this->formItems[] = $this->blankItem();
    }

    public function removeItem(int $index): void
    {
        array_splice($this->formItems, $index, 1);
        $this->recalculate();
    }

    public function updatedFormItems($value, $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $index = (int) $parts[0];
            $field = $parts[1];

            if ($field === 'product_id' && $value) {
                $variants = ProductVariant::where('product_id', $value)->where('is_active', true)
                    ->get()->map(fn ($v) => ['id' => $v->id, 'label' => $v->label()])->toArray();
                $this->formItems[$index]['variants'] = $variants;
                $this->formItems[$index]['variant_id'] = count($variants) === 1 ? (string) $variants[0]['id'] : '';
                $product = Product::find($value);
                if ($product) {
                    $this->formItems[$index]['unit_cost'] = (float) ($product->cost_price ?? 0);
                }
            }
        }
        $this->recalculate();
    }

    public function updatedFormDiscount(): void { $this->recalculate(); }
    public function updatedFormTax(): void { $this->recalculate(); }
    public function updatedFormShipping(): void { $this->recalculate(); }

    private function recalculate(): void
    {
        $subtotal = 0;
        foreach ($this->formItems as &$item) {
            $item['total'] = round((float) ($item['qty'] ?? 0) * (float) ($item['unit_cost'] ?? 0), 2);
            $subtotal += $item['total'];
        }
        unset($item);
        $this->formSubtotal = round($subtotal, 2);
        $this->formTotal = max(0, round(
            $subtotal
            - (float) ($this->formDiscount ?: 0)
            + (float) ($this->formTax ?: 0)
            + (float) ($this->formShipping ?: 0),
            2
        ));
    }

    public function savePurchase(string $status = 'draft'): void
    {
        $this->validate([
            'formVendorId' => 'required|integer',
            'formWarehouseId' => 'required|integer',
            'formDate' => 'required|date',
            'formItems' => 'required|array|min:1',
            'formItems.*.product_id' => 'required|integer',
            'formItems.*.qty' => 'required|numeric|min:0.01',
            'formItems.*.unit_cost' => 'required|numeric|min:0',
        ]);

        $this->recalculate();

        DB::transaction(function () use ($status) {
            if ($this->editId) {
                $purchase = Purchase::findOrFail($this->editId);
                $purchase->update([
                    'vendor_id' => $this->formVendorId,
                    'warehouse_id' => $this->formWarehouseId,
                    'purchase_date' => $this->formDate,
                    'status' => $status,
                    'subtotal' => $this->formSubtotal,
                    'discount' => (float) ($this->formDiscount ?: 0),
                    'tax' => (float) ($this->formTax ?: 0),
                    'shipping_cost' => (float) ($this->formShipping ?: 0),
                    'total' => $this->formTotal,
                    'due' => max(0, $this->formTotal - (float) $purchase->paid),
                    'notes' => $this->formNotes ?: null,
                ]);
                $purchase->items()->delete();
            } else {
                $purchase = Purchase::create([
                    'vendor_id' => $this->formVendorId,
                    'warehouse_id' => $this->formWarehouseId,
                    'purchase_number' => Purchase::generateNumber(),
                    'purchase_date' => $this->formDate,
                    'status' => $status,
                    'subtotal' => $this->formSubtotal,
                    'discount' => (float) ($this->formDiscount ?: 0),
                    'tax' => (float) ($this->formTax ?: 0),
                    'shipping_cost' => (float) ($this->formShipping ?: 0),
                    'total' => $this->formTotal,
                    'paid' => 0,
                    'due' => $this->formTotal,
                    'notes' => $this->formNotes ?: null,
                ]);
            }

            foreach ($this->formItems as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'product_variant_id' => ($item['variant_id'] ?? '') ?: null,
                    'qty_ordered' => $item['qty'],
                    'qty_received' => 0,
                    'unit_cost' => $item['unit_cost'],
                    'total' => $item['total'],
                ]);
            }
        });

        $this->showCreate = false;
        $this->resetCreateForm();
        unset($this->purchases, $this->kpis);
        session()->flash('saved', 'Purchase saved.');
    }

    // ── View ──────────────────────────────────────────────────────────────────

    public function openView(int $id): void
    {
        $this->viewId = $id;
        $this->showView = true;
    }

    // ── Receive Stock ─────────────────────────────────────────────────────────

    public function receiveStock(int $id): void
    {
        $purchase = Purchase::with('items', 'vendor')->findOrFail($id);

        if ($purchase->status === 'received') {
            session()->flash('error', 'Purchase already received.');

            return;
        }

        DB::transaction(function () use ($purchase) {
            foreach ($purchase->items as $item) {
                if (! $item->product_variant_id) {
                    continue;
                }

                $stock = InventoryStock::firstOrNew([
                    'company_id' => $purchase->company_id,
                    'product_variant_id' => $item->product_variant_id,
                    'warehouse_id' => $purchase->warehouse_id,
                ]);
                $stock->quantity = ($stock->quantity ?? 0) + (int) $item->qty_ordered;
                $stock->save();

                StockMovement::create([
                    'company_id' => $purchase->company_id,
                    'product_variant_id' => $item->product_variant_id,
                    'warehouse_id' => $purchase->warehouse_id,
                    'user_id' => auth()->id(),
                    'type' => StockMovementType::In,
                    'quantity' => (int) $item->qty_ordered,
                    'balance_after' => $stock->quantity,
                    'reference' => $purchase->purchase_number,
                    'note' => 'Purchase received from '.$purchase->vendor->name,
                ]);

                $item->update(['qty_received' => $item->qty_ordered]);
            }

            $purchase->update(['status' => 'received', 'received_at' => now()]);
        });

        $this->viewId = $this->viewId; // re-fetch on next render
        unset($this->purchases, $this->kpis);
        session()->flash('saved', 'Stock received and inventory updated.');
    }

    // ── Payment ───────────────────────────────────────────────────────────────

    public function openPayment(int $purchaseId): void
    {
        $purchase = Purchase::findOrFail($purchaseId);
        $this->paymentPurchaseId = $purchaseId;
        $this->paymentAmount = number_format((float) $purchase->due, 2, '.', '');
        $this->paymentMethod = 'cash';
        $this->paymentRef = '';
        $this->paymentProof = null;
        $this->paymentNotes = '';
        $this->paymentDate = now()->toDateString();
        $this->showPayment = true;
        $this->resetValidation();
    }

    public function savePayment(): void
    {
        $this->validate([
            'paymentAmount' => 'required|numeric|min:0.01',
            'paymentMethod' => 'required|in:cash,bank_transfer,mobile_banking,cheque,other',
            'paymentRef' => 'nullable|string|max:100',
            'paymentProof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'paymentNotes' => 'nullable|string|max:500',
            'paymentDate' => 'required|date',
        ]);

        $purchase = Purchase::findOrFail($this->paymentPurchaseId);

        $proofPath = null;
        if ($this->paymentProof) {
            $proofPath = $this->paymentProof->store('purchase-payments', 'public');
        }

        PurchasePayment::create([
            'company_id' => $purchase->company_id,
            'purchase_id' => $purchase->id,
            'vendor_id' => $purchase->vendor_id,
            'amount' => (float) $this->paymentAmount,
            'method' => $this->paymentMethod,
            'reference' => $this->paymentRef ?: null,
            'proof' => $proofPath,
            'notes' => $this->paymentNotes ?: null,
            'paid_at' => $this->paymentDate,
        ]);

        $totalPaid = $purchase->payments()->sum('amount');
        $purchase->update([
            'paid' => $totalPaid,
            'due' => max(0, $purchase->total - $totalPaid),
        ]);

        $this->showPayment = false;
        $this->paymentProof = null;
        unset($this->purchases, $this->kpis);
        session()->flash('saved', 'Payment recorded.');
    }

    public function deletePayment(int $paymentId): void
    {
        $payment = PurchasePayment::findOrFail($paymentId);
        $purchase = $payment->purchase;
        $payment->delete();

        $totalPaid = $purchase->payments()->sum('amount');
        $purchase->update([
            'paid' => $totalPaid,
            'due' => max(0, $purchase->total - $totalPaid),
        ]);

        unset($this->purchases, $this->kpis);
        session()->flash('saved', 'Payment deleted.');
    }

    // ── Delete Purchase ───────────────────────────────────────────────────────

    public function deletePurchase(int $id): void
    {
        $purchase = Purchase::findOrFail($id);
        if ($purchase->status === 'received') {
            session()->flash('error', 'Cannot delete a received purchase. Stock has already been updated.');

            return;
        }
        $purchase->delete();
        $this->showView = false;
        unset($this->purchases, $this->kpis);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function blankItem(): array
    {
        return ['product_id' => '', 'variant_id' => '', 'qty' => 1, 'unit_cost' => 0, 'total' => 0, 'variants' => []];
    }

    private function resetCreateForm(): void
    {
        $this->editId = null;
        $this->formVendorId = $this->formWarehouseId = $this->formNotes = '';
        $this->formDate = now()->toDateString();
        $this->formItems = [$this->blankItem()];
        $this->formDiscount = $this->formTax = $this->formShipping = '0';
        $this->formSubtotal = $this->formTotal = 0;
        $this->resetValidation();
    }

    public function render()
    {
        $viewPurchase = ($this->showView && $this->viewId)
            ? Purchase::with(['vendor', 'warehouse', 'items.product', 'items.variant', 'payments'])->find($this->viewId)
            : null;

        return view('livewire.purchases.index', ['viewPurchase' => $viewPurchase])
            ->layout('components.layouts.app', ['title' => 'Purchases']);
    }
}
