<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Warehouse;

/**
 * Order-level stock accounting. Stock is deducted the moment an order is saved
 * (entry-time commit) and returned when the order is cancelled or edited, using
 * the order's `stock_committed` flag so we never double-deduct or double-restore.
 * Only catalogue lines (those with a product_variant_id) move stock; custom
 * one-off lines are ignored.
 */
class OrderInventory
{
    public function __construct(private StockManager $stock) {}

    /** Deduct stock for every catalogue line. Throws ValidationException if short. */
    public function commit(Order $order, ?Warehouse $warehouse = null): void
    {
        if ($order->stock_committed) {
            return;
        }

        $warehouse ??= Warehouse::default();
        if (! $warehouse) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            $variant = $this->variantFor($item->product_variant_id);
            if (! $variant) {
                continue;
            }
            $this->stock->stockOut($variant, $warehouse, (float) $item->quantity, 'Order '.$order->order_number, 'order:'.$order->id);
        }

        $order->forceFill(['stock_committed' => true])->save();
    }

    /** Return stock for every catalogue line previously committed. */
    public function release(Order $order, ?Warehouse $warehouse = null): void
    {
        if (! $order->stock_committed) {
            return;
        }

        $warehouse ??= Warehouse::default();
        if (! $warehouse) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            $variant = $this->variantFor($item->product_variant_id);
            if (! $variant) {
                continue;
            }
            $this->stock->stockIn($variant, $warehouse, (float) $item->quantity, 'Reversed: Order '.$order->order_number, 'order-reversal:'.$order->id);
        }

        $order->forceFill(['stock_committed' => false])->save();
    }

    private function variantFor(?int $variantId): ?ProductVariant
    {
        return $variantId ? ProductVariant::find($variantId) : null;
    }
}
