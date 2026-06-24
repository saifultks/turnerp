<?php

namespace App\Livewire\Finance;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Transactions extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $type = '';

    public bool $showModal = false;

    public string $tType = 'income';

    public string $category = '';

    public string $amount = '';

    public ?string $payee = null;

    public ?string $reference = null;

    public string $transaction_date = '';

    public ?string $description = null;

    public function mount(): void
    {
        $this->authorize('finance.view');
        $this->transaction_date = now()->toDateString();
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('finance.manage');
        $this->reset(['category', 'amount', 'payee', 'reference', 'description']);
        $this->tType = 'income';
        $this->transaction_date = now()->toDateString();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'tType' => 'required|in:income,expense',
            'category' => 'required|string|max:120',
            'amount' => 'required|numeric|min:0',
            'payee' => 'nullable|string|max:255',
            'reference' => 'nullable|string|max:120',
            'transaction_date' => 'required|date',
            'description' => 'nullable|string',
        ]);

        Transaction::create([
            'type' => $data['tType'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'payee' => $this->payee,
            'reference' => $this->reference,
            'transaction_date' => $data['transaction_date'],
            'description' => $this->description,
            'user_id' => auth()->id(),
        ]);

        $this->showModal = false;
        session()->flash('saved', 'Transaction recorded.');
    }

    public function render()
    {
        $transactions = Transaction::query()
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->search, fn ($q) => $q->where('category', 'like', "%{$this->search}%")->orWhere('reference', 'like', "%{$this->search}%"))
            ->latest('transaction_date')->latest('id')->paginate(20);

        return view('livewire.finance.transactions', [
            'transactions' => $transactions,
            'types' => TransactionType::options(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Transactions']);
    }
}
