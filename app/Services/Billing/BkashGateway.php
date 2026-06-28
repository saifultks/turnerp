<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Services\Billing\Contracts\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * bKash tokenized checkout (PGW). Flow: grant token → create payment (redirect
 * to bKash) → execute payment on the callback to confirm.
 */
class BkashGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'bkash';
    }

    public function label(): string
    {
        return 'bKash';
    }

    public function enabled(): bool
    {
        $c = config('billing.gateways.bkash');

        return filled($c['app_key'] ?? null) && filled($c['app_secret'] ?? null)
            && filled($c['username'] ?? null) && filled($c['password'] ?? null);
    }

    private function base(): string
    {
        return config('billing.gateways.bkash.sandbox')
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
    }

    private function token(): string
    {
        $c = config('billing.gateways.bkash');
        $res = Http::withHeaders(['username' => $c['username'], 'password' => $c['password']])
            ->post($this->base().'/tokenized/checkout/token/grant', [
                'app_key' => $c['app_key'],
                'app_secret' => $c['app_secret'],
            ]);

        $token = $res->json('id_token');
        if (! $token) {
            throw new \RuntimeException($res->json('statusMessage') ?? 'bKash token grant failed.');
        }

        return $token;
    }

    public function createSession(Invoice $invoice): string
    {
        $c = config('billing.gateways.bkash');
        $token = $this->token();

        $res = Http::withHeaders(['Authorization' => $token, 'X-APP-Key' => $c['app_key']])
            ->post($this->base().'/tokenized/checkout/create', [
                'mode' => '0011',
                'payerReference' => $invoice->company->phone ?: $invoice->tran_id,
                'callbackURL' => route('billing.success').'?gw=bkash&tran_id='.$invoice->tran_id,
                'amount' => (string) round((float) $invoice->amount, 2),
                'currency' => 'BDT',
                'intent' => 'sale',
                'merchantInvoiceNumber' => $invoice->number,
            ]);

        $url = $res->json('bkashURL');
        $paymentId = $res->json('paymentID');
        if (! $url || ! $paymentId) {
            throw new \RuntimeException($res->json('statusMessage') ?? 'bKash create payment failed.');
        }

        $invoice->update(['gateway_ref' => $paymentId]);

        return $url;
    }

    public function verify(Invoice $invoice, Request $request): bool
    {
        // bKash redirects back with status=success|failure and the paymentID.
        if ($request->input('status') && $request->input('status') !== 'success') {
            return false;
        }

        $c = config('billing.gateways.bkash');
        $paymentId = $request->input('paymentID') ?: $invoice->gateway_ref;
        if (! $paymentId) {
            return false;
        }

        $token = $this->token();
        $res = Http::withHeaders(['Authorization' => $token, 'X-APP-Key' => $c['app_key']])
            ->post($this->base().'/tokenized/checkout/execute', ['paymentID' => $paymentId]);

        return $res->json('transactionStatus') === 'Completed';
    }
}
