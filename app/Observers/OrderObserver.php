<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Messaging\Messenger;

/**
 * Sends customer notifications (email/SMS) for order lifecycle events,
 * honouring the company's notification preferences (Settings → Notifications).
 * No-ops silently when no gateway is connected, so it is safe everywhere.
 */
class OrderObserver
{
    public function __construct(private Messenger $messenger) {}

    public function created(Order $order): void
    {
        $this->notify($order, 'notify_new_order', fn () => [
            'subject' => 'Order '.$order->order_number.' received',
            'body' => $this->greeting($order)."your order {$order->order_number} has been received. Total: ".$this->money($order).'. Thank you for shopping with '.$this->shop().'.',
        ]);
    }

    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $status = $order->status instanceof OrderStatus ? $order->status : OrderStatus::tryFrom((string) $order->status);
        if (! in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered], true)) {
            return;
        }

        $line = $status === OrderStatus::Delivered
            ? "your order {$order->order_number} has been delivered. Thank you for shopping with ".$this->shop().'.'
            : "your order {$order->order_number} has been shipped and is on the way.";

        $this->notify($order, 'notify_delivery', fn () => [
            'subject' => 'Order '.$order->order_number.' '.$status->value,
            'body' => $this->greeting($order).$line,
        ]);
    }

    /**
     * @param  callable():array{subject:string,body:string}  $build
     */
    private function notify(Order $order, string $settingKey, callable $build): void
    {
        if (! $this->messenger->smsEnabled() && ! $this->messenger->emailEnabled()) {
            return;
        }

        $company = $order->company ?? auth()->user()?->company;
        $pref = $company?->setting($settingKey) ?? [];
        $wantEmail = (bool) ($pref['email'] ?? false);
        $wantSms = (bool) ($pref['sms'] ?? false);
        if (! $wantEmail && ! $wantSms) {
            return;
        }

        $content = $build();
        $email = $order->customer?->email;
        $phone = $order->customer?->phone ?: $order->shipping_phone;
        $meta = ['order_id' => $order->id, 'type' => $settingKey];

        try {
            if ($wantEmail && $this->messenger->emailEnabled() && $email) {
                $this->messenger->email($email, $content['subject'], nl2br(e($content['body'])), $meta);
            }
            if ($wantSms && $this->messenger->smsEnabled() && $phone) {
                $this->messenger->sms($phone, $content['body'], $meta);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function greeting(Order $order): string
    {
        $name = $order->customer?->name ?: $order->shipping_name;

        return $name ? "Dear {$name}, " : 'Dear customer, ';
    }

    private function money(Order $order): string
    {
        return number_format((float) ($order->total ?? 0), 2);
    }

    private function shop(): string
    {
        return optional(auth()->user()?->company)->name ?? config('app.name');
    }
}
