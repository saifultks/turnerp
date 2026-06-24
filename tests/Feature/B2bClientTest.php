<?php

use App\Livewire\B2b\Index;
use App\Models\B2bClient;
use App\Models\Company;
use App\Models\Order;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->company = Company::factory()->create();
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->user->assignRole(Roles::SUPER_ADMIN);
    $this->actingAs($this->user);
});

it('creates a B2B client through the modal', function () {
    Livewire::test(Index::class)
        ->call('create')
        ->set('company_name', 'Fashion House Ltd.')
        ->set('contact_person', 'Mr Rahim')
        ->set('client_type', 'wholesaler')
        ->call('save')
        ->assertHasNoErrors();

    expect(B2bClient::where('company_name', 'Fashion House Ltd.')->exists())->toBeTrue();
});

it('counts reorder opportunities by days since last order', function () {
    $stale = B2bClient::factory()->create(['company_id' => $this->company->id]);
    Order::factory()->create([
        'company_id' => $this->company->id,
        'b2b_client_id' => $stale->id,
        'created_at' => Carbon::now()->subDays(100),
    ]);

    $recent = B2bClient::factory()->create(['company_id' => $this->company->id]);
    Order::factory()->create([
        'company_id' => $this->company->id,
        'b2b_client_id' => $recent->id,
        'created_at' => Carbon::now()->subDays(5),
    ]);

    $buckets = Livewire::test(Index::class)->instance()->reorderBuckets();

    expect($buckets['30'])->toBe(1)
        ->and($buckets['90'])->toBe(1);
});
