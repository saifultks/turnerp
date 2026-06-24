<?php

use App\Enums\OrderStatus;
use App\Livewire\Orders\Index;
use App\Livewire\Settings\Integrations;
use App\Models\Company;
use App\Models\Courier;
use App\Models\IntegrationConnection;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Courier\CourierManager;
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

it('connects a courier integration with dynamic credentials', function () {
    Livewire::test(Integrations::class)
        ->call('connect', 'courier', 'custom')
        ->set('name', 'My Local Courier')
        ->set('creds.base_url', 'https://api.mycourier.test')
        ->set('creds.api_key', 'abc123')
        ->call('save')
        ->assertHasNoErrors();

    $conn = IntegrationConnection::first();
    expect($conn->category)->toBe('courier')
        ->and($conn->platform)->toBe('custom')
        ->and($conn->cred('api_key'))->toBe('abc123')      // stored (encrypted) and readable
        ->and($conn->base_url)->toBe('https://api.mycourier.test');
});

it('validates required provider credentials', function () {
    Livewire::test(Integrations::class)
        ->call('connect', 'website', 'woocommerce')
        ->set('name', 'Store')
        ->set('creds.base_url', '')
        ->call('save')
        ->assertHasErrors(['creds.base_url', 'creds.consumer_key']);
});

it('dispatches a shipment through the courier manager (generic fallback)', function () {
    $courier = Courier::create(['company_id' => $this->company->id, 'name' => 'My Courier', 'type' => 'manual']);
    IntegrationConnection::create([
        'company_id' => $this->company->id, 'category' => 'courier', 'platform' => 'custom',
        'name' => 'My Courier API', 'courier_id' => $courier->id, 'is_active' => true,
        'status' => 'connected', 'credentials' => ['base_url' => 'https://api.mycourier.test'],
    ]);

    $order = Order::factory()->create(['company_id' => $this->company->id]);
    $shipment = Shipment::create([
        'company_id' => $this->company->id, 'order_id' => $order->id, 'courier_id' => $courier->id,
        'status' => 'in_transit', 'cod_amount' => 1500,
    ]);

    $result = app(CourierManager::class)->dispatch($shipment);

    expect($result)->not->toBeNull()
        ->and($result['tracking_number'])->toStartWith('TRK');
});

it('sends a ready-to-ship order to courier from the orders page', function () {
    $courier = Courier::create(['company_id' => $this->company->id, 'name' => 'My Courier', 'type' => 'manual']);
    IntegrationConnection::create([
        'company_id' => $this->company->id, 'category' => 'courier', 'platform' => 'custom',
        'name' => 'My Courier API', 'courier_id' => $courier->id, 'is_active' => true,
        'status' => 'connected', 'credentials' => ['base_url' => 'https://api.mycourier.test'],
    ]);
    $order = Order::factory()->create(['company_id' => $this->company->id, 'status' => OrderStatus::ReadyToShip]);

    Livewire::test(Index::class)
        ->call('openCourierModal', $order->id)
        ->set('sendCourierId', $courier->id)
        ->set('sendCod', '1500')
        ->call('dispatchToCourier')
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Shipped)
        ->and($order->tracking_number)->not->toBeNull()
        ->and(Shipment::where('order_id', $order->id)->exists())->toBeTrue();
});

it('returns null dispatch when courier has no connected integration', function () {
    $courier = Courier::create(['company_id' => $this->company->id, 'name' => 'Plain Courier', 'type' => 'manual']);
    $order = Order::factory()->create(['company_id' => $this->company->id]);
    $shipment = Shipment::create([
        'company_id' => $this->company->id, 'order_id' => $order->id, 'courier_id' => $courier->id, 'status' => 'in_transit',
    ]);

    expect(app(CourierManager::class)->dispatch($shipment))->toBeNull();
});
