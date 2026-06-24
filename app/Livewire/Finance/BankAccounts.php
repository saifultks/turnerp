<?php

namespace App\Livewire\Finance;

use App\Models\BankAccount;
use Livewire\Component;

class BankAccounts extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $type = 'bank';

    public ?string $account_number = null;

    public ?string $branch = null;

    public string $opening_balance = '0';

    public string $current_balance = '0';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('finance.view');
    }

    public function create(): void
    {
        $this->authorize('finance.manage');
        $this->reset(['editingId', 'name', 'account_number', 'branch']);
        $this->type = 'bank';
        $this->opening_balance = '0';
        $this->current_balance = '0';
        $this->is_active = true;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('finance.manage');
        $a = BankAccount::findOrFail($id);
        $this->editingId = $a->id;
        $this->name = $a->name;
        $this->type = $a->type;
        $this->account_number = $a->account_number;
        $this->branch = $a->branch;
        $this->opening_balance = (string) $a->opening_balance;
        $this->current_balance = (string) $a->current_balance;
        $this->is_active = $a->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:bank,cash,mobile',
            'account_number' => 'nullable|string|max:120',
            'branch' => 'nullable|string|max:120',
            'opening_balance' => 'required|numeric',
            'current_balance' => 'required|numeric',
            'is_active' => 'boolean',
        ]);

        BankAccount::updateOrCreate(['id' => $this->editingId], $data);
        $this->showModal = false;
        session()->flash('saved', 'Bank account saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('finance.manage');
        BankAccount::findOrFail($id)->delete();
        session()->flash('saved', 'Bank account deleted.');
    }

    public function render()
    {
        $accounts = BankAccount::orderBy('name')->get();

        return view('livewire.finance.bank-accounts', [
            'accounts' => $accounts,
            'total' => (float) $accounts->where('is_active', true)->sum('current_balance'),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Bank Accounts']);
    }
}
