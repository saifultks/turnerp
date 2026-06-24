<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Company;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderStatusManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->actingAs($this->user); // makes Tenancy resolve to this company
    $this->manager = app(OrderStatusManager::class);
});

function freshOrder(): Order
{
    return Order::factory()->create(['company_id' => test()->company->id]);
}

it('blocks marking delivered without the mandatory settlement fields', function () {
    $order = freshOrder();

    expect(fn () => $this->manager->change($order, OrderStatus::Delivered, [], $this->user))
        ->toThrow(ValidationException::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('marks delivered when all mandatory fields are present and logs history', function () {
    $order = freshOrder();

    $this->manager->change($order, OrderStatus::Delivered, [
        'final_collected_amount' => 1500,
        'payment_method' => PaymentMethod::Cod->value,
        'delivery_date' => '2026-06-14',
        'courier_name' => 'Steadfast',
        'delivery_charge' => 60,
    ], $this->user);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Delivered)
        ->and((float) $order->final_collected_amount)->toBe(1500.0)
        ->and($order->statusHistories()->where('to_status', OrderStatus::Delivered->value)->exists())->toBeTrue();
});

it('requires a note when putting an order on hold', function () {
    $order = freshOrder();

    expect(fn () => $this->manager->change($order, OrderStatus::Hold, [], $this->user))
        ->toThrow(ValidationException::class);

    $this->manager->change($order, OrderStatus::Hold, ['note' => 'Customer asked to wait'], $this->user);
    expect($order->fresh()->hold_note)->toBe('Customer asked to wait');
});

it('requires a reason when cancelling an order', function () {
    $order = freshOrder();

    expect(fn () => $this->manager->change($order, OrderStatus::Cancel, [], $this->user))
        ->toThrow(ValidationException::class);

    $this->manager->change($order, OrderStatus::Cancel, ['note' => 'Duplicate order'], $this->user);
    expect($order->fresh()->cancel_reason)->toBe('Duplicate order');
});

it('isolates orders by company via the global scope', function () {
    freshOrder();
    $other = Company::factory()->create();
    Order::factory()->create(['company_id' => $other->id]);

    // Acting as the first company's user, only its order is visible.
    expect(Order::count())->toBe(1);
});
