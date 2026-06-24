<?php

use App\Enums\OrderStatus;
use App\Livewire\Customers\Index;
use App\Models\Company;
use App\Models\Customer;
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

it('computes customer KPIs (repeat + revenue)', function () {
    $vip = Customer::factory()->create(['company_id' => $this->company->id]);
    Order::factory()->count(2)->create([
        'company_id' => $this->company->id, 'customer_id' => $vip->id,
        'status' => OrderStatus::Delivered, 'final_collected_amount' => 8000,
    ]);
    Customer::factory()->create(['company_id' => $this->company->id]); // one-off, no orders

    $kpis = Livewire::test(Index::class)->instance()->kpis();

    expect($kpis['total'])->toBe(2)
        ->and($kpis['repeat'])->toBe(1)
        ->and($kpis['revenue'])->toBe(16000.0)
        ->and($kpis['orders'])->toBe(2);
});

it('creates a customer through the modal', function () {
    Livewire::test(Index::class)
        ->call('create')
        ->set('name', 'New Customer')
        ->set('ctype', 'wholesale')
        ->set('phone', '01700000000')
        ->call('save')
        ->assertHasNoErrors();

    expect(Customer::where('name', 'New Customer')->where('type', 'wholesale')->exists())->toBeTrue();
});

it('generates a customer code and adds notes + addresses', function () {
    $c = Customer::factory()->create(['company_id' => $this->company->id]);
    expect($c->code)->toBe('CUS'.str_pad((string) (10000 + $c->id), 5, '0', STR_PAD_LEFT));

    Livewire::test(Index::class)
        ->call('selectCustomer', $c->id)
        ->set('noteBody', 'Followed up by phone')
        ->call('addNote')
        ->set('aAddress', '123 Main Rd')
        ->set('aCity', 'Dhaka')
        ->call('addAddress')
        ->assertHasNoErrors();

    expect($c->customerNotes()->count())->toBe(1)
        ->and($c->addresses()->count())->toBe(1);
});

it('filters customers by type', function () {
    Customer::factory()->create(['company_id' => $this->company->id, 'type' => 'wholesale', 'name' => 'Wholesale Co']);
    Customer::factory()->create(['company_id' => $this->company->id, 'type' => 'retail', 'name' => 'Retail Guy']);

    Livewire::test(Index::class)
        ->set('type', 'wholesale')
        ->assertSee('Wholesale Co')
        ->assertDontSee('Retail Guy');
});
