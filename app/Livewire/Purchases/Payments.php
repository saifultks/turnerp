<?php

namespace App\Livewire\Purchases;

use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Vendor;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Payments extends Component
{
    use WithPagination;

    public string $search = '';
    public string $vendorFilter = '';
    public string $methodFilter = '';
    public string $typeFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedVendorFilter(): void { $this->resetPage(); }
    public function updatedMethodFilter(): void { $this->resetPage(); }
    public function updatedTypeFilter(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }

    #[Computed]
    public function payments()
    {
        return PurchasePayment::query()
            ->with(['vendor', 'purchase'])
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('reference', 'like', "%{$this->search}%")
                    ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%{$this->search}%"))
                    ->orWhereHas('purchase', fn ($p) => $p->where('purchase_number', 'like', "%{$this->search}%"));
            }))
            ->when($this->vendorFilter, fn ($q) => $q->where('vendor_id', $this->vendorFilter))
            ->when($this->methodFilter, fn ($q) => $q->where('method', $this->methodFilter))
            ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('paid_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('paid_at', '<=', $this->dateTo))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    #[Computed]
    public function kpis(): array
    {
        $payments  = PurchasePayment::query()->where('type', 'payment');
        $receipts  = PurchasePayment::query()->where('type', 'receipt');

        return [
            'payments_count'   => (clone $payments)->count(),
            'payments_total'   => (clone $payments)->sum('amount'),
            'receipts_count'   => (clone $receipts)->count(),
            'receipts_total'   => (clone $receipts)->sum('amount'),
            'net_outflow'      => (clone $payments)->sum('amount') - (clone $receipts)->sum('amount'),
        ];
    }

    #[Computed]
    public function vendors()
    {
        return Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    public function delete(int $id): void
    {
        $payment  = PurchasePayment::findOrFail($id);
        $purchase = $payment->purchase;
        $payment->delete();

        if ($purchase) {
            $totalPaid = $purchase->payments()->where('type', 'payment')->sum('amount');
            $purchase->update([
                'paid' => $totalPaid,
                'due'  => max(0, $purchase->total - $totalPaid),
            ]);
        }

        unset($this->payments, $this->kpis);
        session()->flash('saved', 'Record deleted.');
    }

    public function render()
    {
        return view('livewire.purchases.payments')
            ->layout('components.layouts.app', ['title' => 'Purchase Payments']);
    }
}
