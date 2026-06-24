<?php

namespace App\Livewire\Purchases;

use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Vendor;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Vendors extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    // Vendor form
    public bool $showForm = false;
    public ?int $editId = null;

    // Vendor receipt (payment received FROM vendor)
    public bool $showReceipt = false;
    public ?int $receiptVendorId = null;
    public string $receiptAmount = '';
    public string $receiptMethod = 'cash';
    public string $receiptRef = '';
    public string $receiptNotes = '';
    public string $receiptDate = '';
    public string $formName = '';
    public string $formCode = '';
    public string $formPhone = '';
    public string $formEmail = '';
    public string $formAddress = '';
    public string $formBankInfo = '';
    public string $formOpeningBalance = '0';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatusFilter(): void { $this->resetPage(); }

    #[Computed]
    public function vendors()
    {
        return Vendor::query()
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('phone', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%");
            }))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === 'active'))
            ->withCount('purchases')
            ->withSum('purchases', 'total')
            ->withSum(['payments as payments_sum_amount' => fn ($q) => $q->where('type', 'payment')], 'amount')
            ->withSum(['payments as receipts_sum_amount' => fn ($q) => $q->where('type', 'receipt')], 'amount')
            ->orderBy('name')
            ->paginate(20);
    }

    #[Computed]
    public function kpis(): array
    {
        $totalPurchases = Purchase::query()->sum('total');
        $totalPaid      = PurchasePayment::query()->where('type', 'payment')->sum('amount');
        $totalReceived  = PurchasePayment::query()->where('type', 'receipt')->sum('amount');
        $openingBal     = Vendor::query()->sum('opening_balance');

        return [
            'total'           => Vendor::query()->count(),
            'active'          => Vendor::query()->where('is_active', true)->count(),
            'total_purchases' => $totalPurchases,
            'total_paid'      => $totalPaid,
            'total_received'  => $totalReceived,
            'total_due'       => $totalPurchases + $openingBal - $totalPaid - $totalReceived,
        ];
    }

    public function openCreate(): void
    {
        $this->resetFormFields();
        $this->editId = null;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $v = Vendor::findOrFail($id);
        $this->editId = $id;
        $this->formName = $v->name;
        $this->formCode = $v->code ?? '';
        $this->formPhone = $v->phone ?? '';
        $this->formEmail = $v->email ?? '';
        $this->formAddress = $v->address ?? '';
        $this->formBankInfo = $v->bank_info ?? '';
        $this->formOpeningBalance = (string) $v->opening_balance;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'formName' => 'required|string|max:255',
            'formCode' => 'nullable|string|max:50',
            'formPhone' => 'nullable|string|max:30',
            'formEmail' => 'nullable|email|max:191',
            'formAddress' => 'nullable|string|max:500',
            'formBankInfo' => 'nullable|string|max:1000',
            'formOpeningBalance' => 'nullable|numeric|min:0',
        ]);

        $payload = [
            'name' => $data['formName'],
            'code' => $data['formCode'] ?: null,
            'phone' => $data['formPhone'] ?: null,
            'email' => $data['formEmail'] ?: null,
            'address' => $data['formAddress'] ?: null,
            'bank_info' => $data['formBankInfo'] ?: null,
            'opening_balance' => (float) ($data['formOpeningBalance'] ?? 0),
        ];

        if ($this->editId) {
            Vendor::findOrFail($this->editId)->update($payload);
        } else {
            Vendor::create($payload + ['is_active' => true]);
        }

        $this->showForm = false;
        $this->resetFormFields();
        unset($this->vendors, $this->kpis);
        session()->flash('saved', 'Vendor saved.');
    }

    public function toggleActive(int $id): void
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->update(['is_active' => ! $vendor->is_active]);
        unset($this->vendors, $this->kpis);
    }

    public function delete(int $id): void
    {
        $vendor = Vendor::findOrFail($id);
        if ($vendor->purchases()->exists()) {
            session()->flash('error', 'Cannot delete a vendor that has purchases.');

            return;
        }
        $vendor->delete();
        unset($this->vendors, $this->kpis);
    }

    public function openReceipt(int $vendorId): void
    {
        $this->receiptVendorId = $vendorId;
        $this->receiptAmount   = '';
        $this->receiptMethod   = 'cash';
        $this->receiptRef      = '';
        $this->receiptNotes    = '';
        $this->receiptDate     = now()->toDateString();
        $this->showReceipt     = true;
    }

    public function saveReceipt(): void
    {
        $data = $this->validate([
            'receiptVendorId' => 'required|integer',
            'receiptAmount'   => 'required|numeric|min:0.01',
            'receiptMethod'   => 'required|string',
            'receiptRef'      => 'nullable|string|max:100',
            'receiptNotes'    => 'nullable|string|max:500',
            'receiptDate'     => 'required|date',
        ]);

        $vendor = Vendor::findOrFail($data['receiptVendorId']);

        PurchasePayment::create([
            'company_id'  => $vendor->company_id,
            'vendor_id'   => $vendor->id,
            'purchase_id' => null,
            'type'        => 'receipt',
            'amount'      => $data['receiptAmount'],
            'method'      => $data['receiptMethod'],
            'reference'   => $data['receiptRef'] ?: null,
            'notes'       => $data['receiptNotes'] ?: null,
            'paid_at'     => $data['receiptDate'],
        ]);

        $this->showReceipt = false;
        $this->resetValidation();
        unset($this->vendors, $this->kpis);
        session()->flash('saved', 'Vendor receipt recorded successfully.');
    }

    private function resetFormFields(): void
    {
        $this->formName = $this->formCode = $this->formPhone = $this->formEmail = $this->formAddress = $this->formBankInfo = '';
        $this->formOpeningBalance = '0';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.purchases.vendors')
            ->layout('components.layouts.app', ['title' => 'Vendors']);
    }
}
