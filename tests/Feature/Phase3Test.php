<?php

use App\Enums\OrderStatus;
use App\Livewire\Courier\Shipments;
use App\Livewire\ReturnsExchange\Index as ReturnsIndex;
use App\Models\Company;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockManager;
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
    $this->warehouse = Warehouse::create(['company_id' => $this->company->id, 'name' => 'Main', 'is_default' => true]);
});

it('creates a shipment and marks the order shipped', function () {
    $order = Order::factory()->create(['company_id' => $this->company->id, 'status' => OrderStatus::ReadyToShip]);
    $courier = Courier::create(['company_id' => $this->company->id, 'name' => 'Steadfast', 'type' => 'steadfast', 'default_charge' => 60]);

    Livewire::test(Shipments::class)
        ->call('openCreate')
        ->set('orderId', $order->id)
        ->set('courierId', $courier->id)
        ->set('codAmount', '1500')
        ->set('charge', '60')
        ->call('createShipment')
        ->assertHasNoErrors();

    expect(Shipment::where('order_id', $order->id)->exists())->toBeTrue()
        ->and($order->fresh()->status)->toBe(OrderStatus::Shipped);
});

it('restocks inventory when a return is completed', function () {
    $product = Product::factory()->create(['company_id' => $this->company->id]);
    $variant = ProductVariant::create(['company_id' => $this->company->id, 'product_id' => $product->id, 'size' => 'M']);
    app(StockManager::class)->stockIn($variant, $this->warehouse, 5);

    $order = Order::factory()->create(['company_id' => $this->company->id, 'status' => OrderStatus::Delivered]);
    $return = ReturnRequest::create([
        'company_id' => $this->company->id, 'order_id' => $order->id,
        'product_variant_id' => $variant->id, 'quantity' => 2, 'restock' => true, 'status' => 'requested',
    ]);

    Livewire::test(ReturnsIndex::class)->call('setReturnStatus', $return->id, 'completed');

    expect($variant->fresh()->totalStock())->toBe(7)
        ->and($return->fresh()->status->value)->toBe('completed');
});
