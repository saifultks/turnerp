<?php

namespace App\Livewire\Finance;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Livewire\Component;
use Livewire\WithPagination;

class Income extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $category = '';

    public string $amount = '';

    public ?string $payee = null;

    public string $transaction_date = '';

    public ?string $description = null;

    public function mount(): void
    {
        $this->authorize('finance.view');
        $this->transaction_date = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('finance.manage');
        $this->reset(['editingId', 'category', 'amount', 'payee', 'description']);
        $this->transaction_date = now()->toDateString();
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('finance.manage');
        $t = Transaction::where('type', TransactionType::Income->value)->findOrFail($id);
        $this->editingId = $t->id;
        $this->category = $t->category ?? '';
        $this->amount = (string) $t->amount;
        $this->payee = $t->payee;
        $this->transaction_date = $t->transaction_date->toDateString();
        $this->description = $t->description;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'category' => 'required|string|max:120',
            'amount' => 'required|numeric|min:0',
            'payee' => 'nullable|string|max:255',
            'transaction_date' => 'required|date',
            'description' => 'nullable|string',
        ]);

        Transaction::updateOrCreate(
            ['id' => $this->editingId],
            array_merge($data, [
                'type' => TransactionType::Income->value,
                'status' => 'completed',
                'txn_no' => $this->editingId ? Transaction::find($this->editingId)?->txn_no : Transaction::nextNumber(),
                'user_id' => auth()->id(),
            ])
        );

        $this->showModal = false;
        session()->flash('saved', 'Income saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('finance.manage');
        Transaction::where('type', TransactionType::Income->value)->findOrFail($id)->delete();
        session()->flash('saved', 'Income deleted.');
    }

    public function render()
    {
        $income = Transaction::query()
            ->where('type', TransactionType::Income->value)
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('category', 'like', "%{$this->search}%")->orWhere('payee', 'like', "%{$this->search}%")))
            ->latest('transaction_date')->latest('id')->paginate(15);

        return view('livewire.finance.income', [
            'income' => $income,
            'total' => (float) Transaction::where('type', TransactionType::Income->value)->sum('amount'),
            'thisMonth' => (float) Transaction::where('type', TransactionType::Income->value)->where('transaction_date', '>=', now()->startOfMonth())->sum('amount'),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Income']);
    }
}
