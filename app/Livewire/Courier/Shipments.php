<?php

namespace App\Livewire\Courier;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\CourierManager;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Shipments extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $courier = '';

    #[Url]
    public int $perPage = 15;

    // Create modal
    public bool $showCreate = false;

    public ?int $orderId = null;

    public ?int $courierId = null;

    public string $tracking = '';

    public string $codAmount = '';

    public string $charge = '';

    // Status modal
    public bool $showStatus = false;

    public ?int $shipmentId = null;

    public string $newStatus = '';

    public string $collected = '';

    public function mount(): void
    {
        $this->authorize('couriers.view');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'courier', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function openCreate(): void
    {
        $this->authorize('couriers.manage');
        $this->reset(['orderId', 'courierId', 'tracking', 'codAmount', 'charge']);
        $this->showCreate = true;
    }

    public function updatedOrderId($value): void
    {
        if ($value && ($order = Order::find($value))) {
            $this->codAmount = (string) $order->total;
        }
    }

    public function updatedCourierId($value): void
    {
        if ($value && ($courier = Courier::find($value))) {
            $this->charge = (string) $courier->default_charge;
        }
    }

    public function createShipment(CourierManager $courierManager): void
    {
        $this->authorize('couriers.manage');
        $data = $this->validate([
            'orderId' => 'required|exists:orders,id',
            'courierId' => 'required|exists:couriers,id',
            'tracking' => 'nullable|string|max:100',
            'codAmount' => 'nullable|numeric|min:0',
            'charge' => 'nullable|numeric|min:0',
        ]);

        $order = Order::findOrFail($data['orderId']);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier_id' => $data['courierId'],
            'tracking_number' => $this->tracking ?: null,
            'status' => ShipmentStatus::InTransit,
            'cod_amount' => $this->codAmount ?: 0,
            'courier_charge' => $this->charge ?: 0,
            'shipped_at' => now(),
        ]);

        // If the courier has a connected integration, push the shipment to its API.
        $result = $courierManager->dispatch($shipment);
        if ($result && ! empty($result['tracking_number'])) {
            $shipment->update(['tracking_number' => $shipment->tracking_number ?: $result['tracking_number']]);
        }

        // Reflect on the order: courier, tracking, mark shipped.
        $order->update([
            'courier_name' => $shipment->courier?->name,
            'tracking_number' => $shipment->tracking_number,
        ]);
        $order->statusHistories()->create([
            'user_id' => auth()->id(),
            'from_status' => $order->status,
            'to_status' => OrderStatus::Shipped,
            'note' => 'Shipment created.',
        ]);
        $order->update(['status' => OrderStatus::Shipped]);

        $this->showCreate = false;
        session()->flash('saved', "Shipment created for {$order->order_number}.");
    }

    public function openStatus(int $id): void
    {
        $this->authorize('couriers.manage');
        $shipment = Shipment::findOrFail($id);
        $this->shipmentId = $id;
        $this->newStatus = $shipment->status->value;
        $this->collected = (string) $shipment->collected_amount;
        $this->showStatus = true;
    }

    public function updateStatus(): void
    {
        $this->authorize('couriers.manage');
        $target = ShipmentStatus::tryFrom($this->newStatus);
        if (! $target) {
            throw ValidationException::withMessages(['newStatus' => 'Choose a status.']);
        }

        $shipment = Shipment::findOrFail($this->shipmentId);
        $shipment->status = $target;

        if ($target === ShipmentStatus::Delivered) {
            $shipment->collected_amount = $this->collected ?: 0;
            $shipment->delivered_at = now();
        }
        $shipment->save();

        $this->showStatus = false;
        session()->flash('saved', 'Shipment updated.');
    }

    public function kpis(): array
    {
        return [
            'total' => Shipment::count(),
            'in_transit' => Shipment::where('status', ShipmentStatus::InTransit->value)->count(),
            'delivered' => Shipment::where('status', ShipmentStatus::Delivered->value)->count(),
            'cod_pending' => (float) Shipment::where('status', ShipmentStatus::InTransit->value)->sum('cod_amount'),
            'charges' => (float) Shipment::sum('courier_charge'),
        ];
    }

    public function render()
    {
        $shipments = Shipment::query()
            ->with(['order.customer', 'courier'])
            ->when($this->search, fn ($q) => $q->where('tracking_number', 'like', "%{$this->search}%")
                ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->courier, fn ($q) => $q->where('courier_id', $this->courier))
            ->latest()
            ->paginate($this->perPage);

        return view('livewire.courier.shipments', [
            'shipments' => $shipments,
            'kpis' => $this->kpis(),
            'statuses' => ShipmentStatus::options(),
            'couriers' => Courier::where('is_active', true)->orderBy('name')->get(),
            'shippableOrders' => Order::whereIn('status', [OrderStatus::ReadyToShip->value, OrderStatus::Pending->value, OrderStatus::Shipped->value])
                ->latest()->limit(100)->get(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Courier']);
    }
}
