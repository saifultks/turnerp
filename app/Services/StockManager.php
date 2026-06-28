<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\InventoryStock;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single entry point for all stock changes. Every operation updates the
 * inventory_stocks balance and writes an immutable stock_movements record so
 * the stock history is always reconstructable.
 */
class StockManager
{
    public function stockIn(ProductVariant $variant, Warehouse $warehouse, float $qty, ?string $note = null, string $reference = 'manual'): StockMovement
    {
        $this->assertPositive($qty);

        return $this->apply($variant, $warehouse, $qty, StockMovementType::In, $note, $reference);
    }

    public function stockOut(ProductVariant $variant, Warehouse $warehouse, float $qty, ?string $note = null, string $reference = 'manual'): StockMovement
    {
        $this->assertPositive($qty);

        return $this->apply($variant, $warehouse, -$qty, StockMovementType::Out, $note, $reference);
    }

    /** Set the on-hand quantity to an absolute value (stock take). */
    public function adjust(ProductVariant $variant, Warehouse $warehouse, float $newQuantity, ?string $note = null): StockMovement
    {
        if ($newQuantity < 0) {
            throw ValidationException::withMessages(['quantity' => 'Adjusted quantity cannot be negative.']);
        }

        return DB::transaction(function () use ($variant, $warehouse, $newQuantity, $note) {
            $stock = $this->lockStock($variant, $warehouse);
            $delta = $newQuantity - (float) $stock->quantity;
            $stock->quantity = $newQuantity;
            $stock->save();

            return $this->logMovement($variant, $warehouse, $delta, $newQuantity, StockMovementType::Adjustment, $note, 'stock-take');
        });
    }

    public function transfer(ProductVariant $variant, Warehouse $from, Warehouse $to, float $qty, ?string $note = null): array
    {
        $this->assertPositive($qty);

        if ($from->is($to)) {
            throw ValidationException::withMessages(['warehouse' => 'Source and destination warehouses must differ.']);
        }

        return DB::transaction(function () use ($variant, $from, $to, $qty, $note) {
            $out = $this->apply($variant, $from, -$qty, StockMovementType::TransferOut, $note, 'transfer:to:'.$to->id);
            $in = $this->apply($variant, $to, $qty, StockMovementType::TransferIn, $note, 'transfer:from:'.$from->id);

            return [$out, $in];
        });
    }

    /** Apply a signed delta with stock-availability guard, returning the movement. */
    protected function apply(ProductVariant $variant, Warehouse $warehouse, float $delta, StockMovementType $type, ?string $note, string $reference): StockMovement
    {
        return DB::transaction(function () use ($variant, $warehouse, $delta, $type, $note, $reference) {
            $stock = $this->lockStock($variant, $warehouse);
            $newBalance = round((float) $stock->quantity + $delta, 3);

            if ($newBalance < 0) {
                $available = rtrim(rtrim(number_format((float) $stock->quantity, 3, '.', ''), '0'), '.');
                throw ValidationException::withMessages([
                    'quantity' => "Not enough stock in {$warehouse->name}. Available: {$available}.",
                ]);
            }

            $stock->quantity = $newBalance;
            $stock->save();

            return $this->logMovement($variant, $warehouse, $delta, $newBalance, $type, $note, $reference);
        });
    }

    protected function lockStock(ProductVariant $variant, Warehouse $warehouse): InventoryStock
    {
        return InventoryStock::firstOrCreate(
            ['product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id],
            ['quantity' => 0]
        );
    }

    protected function logMovement(ProductVariant $variant, Warehouse $warehouse, float $qty, float $balance, StockMovementType $type, ?string $note, string $reference): StockMovement
    {
        return StockMovement::create([
            'product_variant_id' => $variant->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => auth()->id(),
            'type' => $type,
            'quantity' => $qty,
            'balance_after' => $balance,
            'reference' => $reference,
            'note' => $note,
        ]);
    }

    protected function assertPositive(float $qty): void
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
        }
    }
}
