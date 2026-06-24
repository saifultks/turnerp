<?php

namespace App\Livewire\Courier;

use App\Models\Courier;
use App\Models\PickupRequest;
use Livewire\Component;
use Livewire\WithPagination;

class Pickups extends Component
{
    use WithPagination;

    public bool $showModal = false;

    public ?int $courierId = null;

    public string $pickupDate = '';

    public ?string $address = null;

    public string $itemsCount = '1';

    public ?string $note = null;

    public function mount(): void
    {
        $this->authorize('couriers.view');
        $this->pickupDate = now()->addDay()->toDateString();
    }

    public function create(): void
    {
        $this->authorize('couriers.manage');
        $this->reset(['courierId', 'address', 'itemsCount', 'note']);
        $this->itemsCount = '1';
        $this->pickupDate = now()->addDay()->toDateString();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('couriers.manage');
        $data = $this->validate([
            'courierId' => 'nullable|exists:couriers,id',
            'pickupDate' => 'required|date',
            'address' => 'nullable|string|max:255',
            'itemsCount' => 'required|integer|min:1',
            'note' => 'nullable|string',
        ]);

        PickupRequest::create([
            'courier_id' => $data['courierId'],
            'pickup_date' => $data['pickupDate'],
            'address' => $this->address,
            'items_count' => $data['itemsCount'],
            'status' => 'requested',
            'note' => $this->note,
        ]);

        $this->showModal = false;
        session()->flash('saved', 'Pickup request created.');
    }

    public function setStatus(int $id, string $status): void
    {
        $this->authorize('couriers.manage');
        PickupRequest::findOrFail($id)->update(['status' => $status]);
        session()->flash('saved', "Pickup marked {$status}.");
    }

    public function render()
    {
        return view('livewire.courier.pickups', [
            'pickups' => PickupRequest::with('courier')->latest()->paginate(15),
            'couriers' => Courier::where('is_active', true)->orderBy('name')->get(),
        ])->layout('components.layouts.app', ['title' => 'Pickup Requests']);
    }
}
