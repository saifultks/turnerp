<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Applies an order status change while enforcing the business rules from the
 * spec and recording a timeline entry. All field requirements per target
 * status live here so every entry point (UI, API, import) stays consistent.
 */
class OrderStatusManager
{
    /**
     * @param  array<string, mixed>  $data  Extra fields required by the target status.
     *
     * @throws ValidationException
     */
    public function change(Order $order, OrderStatus $to, array $data, ?User $user = null): Order
    {
        $from = $order->status;

        $this->guard($to, $data);

        return DB::transaction(function () use ($order, $from, $to, $data, $user) {
            $order->status = $to;

            match ($to) {
                OrderStatus::Hold => $order->hold_note = $data['note'],
                OrderStatus::Cancel => $order->cancel_reason = $data['note'] ?? $data['cancel_reason'] ?? null,
                OrderStatus::Delivered => $this->applyDelivery($order, $data),
                default => null,
            };

            $order->save();

            // Deduct stock the first time an order is marked delivered
            if ($to === OrderStatus::Delivered && $from !== OrderStatus::Delivered) {
                $this->deductStockForOrder($order);
            }

            $order->statusHistories()->create([
                'user_id' => $user?->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $data['note'] ?? null,
            ]);

            return $order;
        });
    }

    /**
     * Validate that the data required for the target status is present.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    protected function guard(OrderStatus $to, array $data): void
    {
        $errors = [];

        if ($to === OrderStatus::Hold && blank($data['note'] ?? null)) {
            $errors['note'] = 'A note is required when putting an order on hold.';
        }

        if ($to === OrderStatus::Cancel && blank($data['note'] ?? null) && blank($data['cancel_reason'] ?? null)) {
            $errors['note'] = 'A cancel reason is required when cancelling an order.';
        }

        if ($to === OrderStatus::Delivered) {
            $required = [
                'final_collected_amount' => 'Final collected amount is required to mark as delivered.',
                'payment_method' => 'Payment method is required to mark as delivered.',
                'delivery_date' => 'Delivery date is required to mark as delivered.',
                'courier_name' => 'Courier name is required to mark as delivered.',
                'delivery_charge' => 'Delivery charge is required to mark as delivered.',
            ];

            foreach ($required as $field => $message) {
                if (! array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
                    $errors[$field] = $message;
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param array<string, mixed> $data */
    protected function applyDelivery(Order $order, array $data): void
    {
        $order->final_collected_amount = $data['final_collected_amount'];
        $order->payment_method = $data['payment_method'];
        $order->delivery_date = $data['delivery_date'];
        $order->courier_name = $data['courier_name'];
        $order->delivery_charge = $data['delivery_charge'];

        if (! blank($data['tracking_number'] ?? null)) {
            $order->tracking_number = $data['tracking_number'];
        }
    }

    protected function deductStockForOrder(Order $order): void
    {
        $warehouse = Warehouse::default();
        if (! $warehouse) {
            return;
        }

        $stockManager = app(StockManager::class);
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if (! $item->product_variant_id) {
                continue;
            }

            $variant = ProductVariant::find($item->product_variant_id);
            if (! $variant) {
                continue;
            }

            try {
                $stockManager->stockOut(
                    $variant,
                    $warehouse,
                    (int) $item->quantity,
                    'Delivered: '.$order->order_number
                );
            } catch (\Throwable) {
                // Stock insufficient — allow delivery; inventory can be reconciled later
            }
        }
    }
}
