<?php

namespace App\Livewire\Finance;

use App\Models\Payable;
use Livewire\Component;
use Livewire\WithPagination;

class Payables extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $party = '';

    public ?string $reference = null;

    public string $amount = '';

    public string $paid_amount = '0';

    public ?string $invoice_date = null;

    public ?string $due_date = null;

    public ?string $notes = null;

    public function mount(): void
    {
        $this->authorize('finance.view');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('finance.manage');
        $this->reset(['editingId', 'party', 'reference', 'amount', 'notes']);
        $this->paid_amount = '0';
        $this->invoice_date = now()->toDateString();
        $this->due_date = now()->addDays(30)->toDateString();
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('finance.manage');
        $p = Payable::findOrFail($id);
        $this->editingId = $p->id;
        $this->party = $p->party;
        $this->reference = $p->reference;
        $this->amount = (string) $p->amount;
        $this->paid_amount = (string) $p->paid_amount;
        $this->invoice_date = $p->invoice_date?->toDateString();
        $this->due_date = $p->due_date?->toDateString();
        $this->notes = $p->notes;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'party' => 'required|string|max:160',
            'reference' => 'nullable|string|max:120',
            'amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'invoice_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $data['status'] = $data['paid_amount'] >= $data['amount'] ? 'paid' : ($data['paid_amount'] > 0 ? 'partial' : 'pending');
        Payable::updateOrCreate(['id' => $this->editingId], $data);
        $this->showModal = false;
        session()->flash('saved', 'Payable saved.');
    }

    public function markPaid(int $id): void
    {
        $this->authorize('finance.manage');
        $p = Payable::findOrFail($id);
        $p->update(['paid_amount' => $p->amount, 'status' => 'paid']);
        session()->flash('saved', 'Marked as paid.');
    }

    public function delete(int $id): void
    {
        $this->authorize('finance.manage');
        Payable::findOrFail($id)->delete();
        session()->flash('saved', 'Payable deleted.');
    }

    public function render()
    {
        $rows = Payable::query()
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByRaw("FIELD(status,'pending','partial','paid')")->orderBy('due_date')->paginate(12);

        $open = Payable::where('status', '!=', 'paid')->get();
        $buckets = ['0-30' => 0.0, '31-60' => 0.0, '61-90' => 0.0, '90+' => 0.0];
        foreach ($open as $p) {
            $buckets[$p->agingBucket()] += $p->outstanding;
        }

        return view('livewire.finance.ledger', [
            'kind' => 'Payable',
            'active' => 'payables',
            'partyLabel' => 'Supplier',
            'rows' => $rows,
            'outstanding' => (float) $open->sum(fn ($p) => $p->outstanding),
            'overdue' => (float) $open->filter(fn ($p) => $p->due_date && $p->due_date->isPast())->sum(fn ($p) => $p->outstanding),
            'buckets' => $buckets,
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Payables']);
    }
}
