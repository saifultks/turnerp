<?php

namespace App\Livewire\Inventory;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class History extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $type = '';

    public function mount(): void
    {
        $this->authorize('inventory.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $movements = StockMovement::query()
            ->with(['variant.product', 'warehouse', 'user'])
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->search, fn ($q) => $q->whereHas('variant.product', fn ($p) => $p->where('name', 'like', "%{$this->search}%")))
            ->latest()
            ->paginate(25);

        return view('livewire.inventory.history', [
            'movements' => $movements,
            'types' => StockMovementType::options(),
        ])->layout('components.layouts.app', ['title' => 'Stock History']);
    }
}
