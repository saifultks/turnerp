<?php

use App\Enums\FollowUpOutcome;
use App\Enums\OrderStatus;
use App\Livewire\FollowUps\Center;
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

it('filters orders by queue status', function () {
    Order::factory()->create(['company_id' => $this->company->id, 'status' => OrderStatus::Pending]);
    Order::factory()->create(['company_id' => $this->company->id, 'status' => OrderStatus::NoResponse]);

    Livewire::test(Center::class)
        ->assertSet('queue', 'today')
        ->call('setQueue', 'pending')
        ->assertSee('DT-')
        ->call('setQueue', 'no_response')
        ->assertSet('queue', 'no_response');

    expect(Order::where('status', OrderStatus::NoResponse)->count())->toBe(1);
});

it('logs a follow-up and moves the order to a follow-up status', function () {
    $order = Order::factory()->create(['company_id' => $this->company->id, 'status' => OrderStatus::Pending]);

    Livewire::test(Center::class)
        ->call('openModal', $order->id)
        ->set('outcome', FollowUpOutcome::CallLater->value)
        ->set('call_note', 'Will confirm tomorrow')
        ->set('status_after', OrderStatus::FollowUp01->value)
        ->set('next_follow_up_at', '2026-06-16T10:00')
        ->call('logFollowUp')
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::FollowUp01)
        ->and($order->followUps()->count())->toBe(1)
        ->and($order->last_contacted_at)->not->toBeNull()
        ->and($order->next_follow_up_at?->format('Y-m-d'))->toBe('2026-06-16');
});

it('enforces the hold-note rule when moving to hold via follow-up', function () {
    $order = Order::factory()->create(['company_id' => $this->company->id, 'status' => OrderStatus::Pending]);

    // call_note empty -> Hold should fail the rule engine
    Livewire::test(Center::class)
        ->call('openModal', $order->id)
        ->set('outcome', FollowUpOutcome::NoResponse->value)
        ->set('status_after', OrderStatus::Hold->value)
        ->set('call_note', '')
        ->call('logFollowUp')
        ->assertHasErrors('note');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});
