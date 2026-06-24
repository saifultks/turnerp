<?php

namespace App\Livewire\Courier;

use App\Enums\ShipmentStatus;
use App\Models\Courier;
use App\Models\Shipment;
use Livewire\Component;

class Cod extends Component
{
    public function mount(): void
    {
        $this->authorize('couriers.view');
    }

    public function markRemitted(int $courierId): void
    {
        $this->authorize('couriers.manage');
        Shipment::where('courier_id', $courierId)
            ->where('status', ShipmentStatus::Delivered->value)
            ->whereNull('remitted_at')
            ->update(['remitted_at' => now()]);
        session()->flash('saved', 'Marked pending COD as remitted.');
    }

    public function render()
    {
        $rows = Courier::query()
            ->withSum(['shipments as collected' => fn ($q) => $q->where('status', ShipmentStatus::Delivered->value)], 'collected_amount')
            ->withSum(['shipments as pending' => fn ($q) => $q->where('status', ShipmentStatus::Delivered->value)->whereNull('remitted_at')], 'collected_amount')
            ->withSum(['shipments as remitted' => fn ($q) => $q->where('status', ShipmentStatus::Delivered->value)->whereNotNull('remitted_at')], 'collected_amount')
            ->orderByDesc('collected')
            ->get();

        return view('livewire.courier.cod', [
            'rows' => $rows,
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'COD Remittance']);
    }
}
