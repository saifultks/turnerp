<?php

namespace App\Livewire\Platform;

use App\Models\Invoice;
use App\Services\Billing\BillingService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Payments extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    /** Confirm a pending (manual) payment — marks paid + extends subscription. */
    public function markPaid(int $invoiceId, BillingService $billing): void
    {
        $invoice = Invoice::findOrFail($invoiceId);
        $billing->markPaid($invoice);
        session()->flash('platform', "Invoice {$invoice->number} marked paid — subscription extended.");
    }

    public function render()
    {
        $invoices = Invoice::with(['company', 'plan'])
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->latest()->paginate(20);

        return view('livewire.platform.payments', [
            'invoices' => $invoices,
            'collected' => (float) Invoice::where('status', 'paid')->sum('amount'),
            'pending' => Invoice::where('status', 'pending')->count(),
        ])->layout('components.layouts.platform', ['title' => 'Payments']);
    }
}
