<?php

namespace App\Livewire\Finance;

use App\Models\Account;
use Livewire\Component;

class ChartOfAccounts extends Component
{
    public string $typeFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public ?string $code = null;

    public string $name = '';

    public string $type = 'asset';

    public ?string $description = null;

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('finance.view');
    }

    public function create(): void
    {
        $this->authorize('finance.manage');
        $this->reset(['editingId', 'code', 'name', 'description']);
        $this->type = 'asset';
        $this->is_active = true;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('finance.manage');
        $a = Account::findOrFail($id);
        $this->editingId = $a->id;
        $this->code = $a->code;
        $this->name = $a->name;
        $this->type = $a->type;
        $this->description = $a->description;
        $this->is_active = $a->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'code' => 'nullable|string|max:40',
            'name' => 'required|string|max:160',
            'type' => 'required|in:asset,liability,equity,income,expense',
            'description' => 'nullable|string|max:300',
            'is_active' => 'boolean',
        ]);

        Account::updateOrCreate(['id' => $this->editingId], $data);
        $this->showModal = false;
        session()->flash('saved', 'Account saved.');
    }

    public function delete(int $id): void
    {
        $this->authorize('finance.manage');
        Account::findOrFail($id)->delete();
        session()->flash('saved', 'Account deleted.');
    }

    public function render()
    {
        $accounts = Account::query()
            ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
            ->orderByRaw("FIELD(type,'asset','liability','equity','income','expense')")->orderBy('code')->orderBy('name')->get();

        return view('livewire.finance.chart-of-accounts', [
            'accounts' => $accounts,
            'grouped' => $accounts->groupBy('type'),
            'counts' => Account::selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type'),
        ])->layout('components.layouts.app', ['title' => 'Chart of Accounts']);
    }
}
