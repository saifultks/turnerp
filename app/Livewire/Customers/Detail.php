<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Livewire\Component;

class Detail extends Component
{
    public Customer $customer;

    public function mount(Customer $customer): void
    {
        $this->authorize('customers.view');
        $this->customer = $customer;
    }

    public function render()
    {
        $orders = $this->customer->orders()->latest()->paginate(10);

        $totalPurchase = (float) $this->customer->deliveredOrders()->sum('final_collected_amount');

        return view('livewire.customers.detail', [
            'orders' => $orders,
            'totalOrders' => $this->customer->orders()->count(),
            'totalPurchase' => $totalPurchase,
            'lastOrderAt' => $this->customer->orders()->max('created_at'),
        ])->layout('components.layouts.app', ['title' => $this->customer->name]);
    }
}
