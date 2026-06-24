<?php

namespace App\Livewire\Courier;

use App\Enums\ShipmentStatus;
use App\Models\Courier;
use Livewire\Component;

class Performance extends Component
{
    public function mount(): void
    {
        $this->authorize('couriers.view');
    }

    public function render()
    {
        $rows = Courier::query()
            ->withCount([
                'shipments',
                'shipments as delivered' => fn ($q) => $q->where('status', ShipmentStatus::Delivered->value),
                'shipments as transit' => fn ($q) => $q->where('status', ShipmentStatus::InTransit->value),
                'shipments as returned' => fn ($q) => $q->where('status', ShipmentStatus::Returned->value),
                'shipments as cancelled' => fn ($q) => $q->where('status', ShipmentStatus::Cancelled->value),
            ])
            ->orderByDesc('shipments_count')
            ->get();

        return view('livewire.courier.performance', ['rows' => $rows])
            ->layout('components.layouts.app', ['title' => 'Delivery Performance']);
    }
}
