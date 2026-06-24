<?php

use App\Models\Company;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->actingAs($this->user);

    $this->product = Product::factory()->create(['company_id' => $this->company->id]);
    $this->variant = ProductVariant::create([
        'company_id' => $this->company->id,
        'product_id' => $this->product->id,
        'color' => 'Black', 'size' => 'M',
    ]);
    $this->wh = Warehouse::create(['company_id' => $this->company->id, 'name' => 'Main', 'is_default' => true]);
    $this->wh2 = Warehouse::create(['company_id' => $this->company->id, 'name' => 'Outlet']);
    $this->stock = app(StockManager::class);
});

it('stocks in and logs a movement with balance', function () {
    $m = $this->stock->stockIn($this->variant, $this->wh, 20, 'initial');

    expect($this->variant->totalStock())->toBe(20)
        ->and($m->balance_after)->toBe(20)
        ->and($m->quantity)->toBe(20);
});

it('blocks stocking out more than available', function () {
    $this->stock->stockIn($this->variant, $this->wh, 5);

    expect(fn () => $this->stock->stockOut($this->variant, $this->wh, 10))
        ->toThrow(ValidationException::class);

    expect($this->variant->totalStock())->toBe(5);
});

it('adjusts stock to an absolute value', function () {
    $this->stock->stockIn($this->variant, $this->wh, 8);
    $m = $this->stock->adjust($this->variant, $this->wh, 30, 'stock take');

    expect($this->variant->fresh()->totalStock())->toBe(30)
        ->and($m->quantity)->toBe(22); // delta logged
});

it('transfers stock between warehouses', function () {
    $this->stock->stockIn($this->variant, $this->wh, 15);
    $this->stock->transfer($this->variant, $this->wh, $this->wh2, 6);

    expect((int) $this->variant->stocks()->where('warehouse_id', $this->wh->id)->sum('quantity'))->toBe(9)
        ->and((int) $this->variant->stocks()->where('warehouse_id', $this->wh2->id)->sum('quantity'))->toBe(6)
        ->and($this->variant->totalStock())->toBe(15);
});
