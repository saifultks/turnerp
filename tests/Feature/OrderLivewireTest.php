<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Orders\Index;
use App\Livewire\Orders\OrderForm;
use App\Models\Company;
use App\Models\Order;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->company = Company::factory()->create();
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->user->assignRole(Roles::SUPER_ADMIN);
    $this->actingAs($this->user);
});

it('creates an order with items through the form', function () {
    Livewire::test(OrderForm::class)
        ->set('shipping_name', 'Karim')
        ->set('shipping_phone', '01711000000')
        ->set('shipping_city', 'Dhaka')
        ->set('source', 'facebook')
        ->set('items', [
            ['product_name' => 'Polo Shirt', 'sku' => 'PS-1', 'color' => 'Black', 'size' => 'L', 'quantity' => 2, 'unit_price' => '750'],
        ])
        ->set('shipping_charge', '60')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('orders.index'));

    $order = Order::first();
    expect($order)->not->toBeNull()
        ->and($order->order_number)->toBe('DT-000001')
        ->and((float) $order->total)->toBe(1560.0)
        ->and($order->items)->toHaveCount(1)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->statusHistories()->count())->toBe(1);
});

it('changes status to delivered via the index modal with mandatory fields', function () {
    $order = Order::factory()->create(['company_id' => $this->company->id]);

    Livewire::test(Index::class)
        ->call('openStatusModal', $order->id)
        ->set('targetStatus', OrderStatus::Delivered->value)
        ->set('final_collected_amount', '1500')
        ->set('payment_method', PaymentMethod::Cod->value)
        ->set('delivery_date', '2026-06-14')
        ->set('courier_name', 'Pathao')
        ->set('delivery_charge', '60')
        ->call('changeStatus')
        ->assertHasNoErrors();

    expect($order->fresh()->status)->toBe(OrderStatus::Delivered);
});

it('rejects delivered from the modal when fields are missing', function () {
    $order = Order::factory()->create(['company_id' => $this->company->id]);

    Livewire::test(Index::class)
        ->call('openStatusModal', $order->id)
        ->set('targetStatus', OrderStatus::Delivered->value)
        ->call('changeStatus')
        ->assertHasErrors('final_collected_amount');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});
