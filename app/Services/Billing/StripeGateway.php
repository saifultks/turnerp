<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Services\Billing\Contracts\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Stripe Checkout (hosted) via the REST API — no SDK required. The plan amount
 * is charged in the configured currency's smallest unit (e.g. cents).
 */
class StripeGateway implements PaymentGateway
{
    private const API = 'https://api.stripe.com/v1';

    public function key(): string
    {
        return 'stripe';
    }

    public function label(): string
    {
        return 'Stripe (Card)';
    }

    public function enabled(): bool
    {
        return filled(config('billing.gateways.stripe.secret'));
    }

    public function createSession(Invoice $invoice): string
    {
        $secret = config('billing.gateways.stripe.secret');
        $currency = strtolower(config('billing.gateways.stripe.currency', 'usd'));
        $name = ($invoice->plan?->name ?? 'Subscription').' — '.$invoice->months.' month(s)';

        $success = route('billing.success').'?gw=stripe&tran_id='.$invoice->tran_id.'&session_id={CHECKOUT_SESSION_ID}';
        $cancel = route('billing.cancel').'?gw=stripe&tran_id='.$invoice->tran_id;

        $res = Http::asForm()->withToken($secret)->post(self::API.'/checkout/sessions', [
            'mode' => 'payment',
            'success_url' => $success,
            'cancel_url' => $cancel,
            'client_reference_id' => $invoice->tran_id,
            'metadata' => ['invoice_id' => $invoice->id, 'tran_id' => $invoice->tran_id],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => (int) round((float) $invoice->amount * 100),
                    'product_data' => ['name' => $name],
                ],
            ]],
        ]);

        if (! $res->successful() || empty($res->json('url'))) {
            throw new \RuntimeException($res->json('error.message') ?? 'Could not start Stripe checkout.');
        }

        // Keep the session id so the callback can verify it.
        $invoice->update(['gateway_ref' => $res->json('id')]);

        return $res->json('url');
    }

    public function verify(Invoice $invoice, Request $request): bool
    {
        $secret = config('billing.gateways.stripe.secret');
        $sessionId = $request->input('session_id') ?: $invoice->gateway_ref;
        if (! $sessionId) {
            return false;
        }

        $res = Http::withToken($secret)->get(self::API.'/checkout/sessions/'.$sessionId);

        return $res->successful()
            && $res->json('payment_status') === 'paid'
            && $res->json('client_reference_id') === $invoice->tran_id;
    }
}
