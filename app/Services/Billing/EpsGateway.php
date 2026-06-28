<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Services\Billing\Contracts\PaymentGateway;
use Illuminate\Http\Request;

/**
 * EPS (eps.com.bd) merchant gateway. Flow: obtain a bearer token with the
 * merchant username/password, create a transaction to get the redirect URL,
 * then verify on the return callback. Finish the API exchange against your
 * live EPS merchant account before enabling in production.
 */
class EpsGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'eps';
    }

    public function label(): string
    {
        return 'EPS';
    }

    public function enabled(): bool
    {
        $c = config('billing.gateways.eps');

        return filled($c['merchant_id'] ?? null) && filled($c['store_id'] ?? null)
            && filled($c['username'] ?? null) && filled($c['password'] ?? null);
    }

    public function createSession(Invoice $invoice): string
    {
        throw new \RuntimeException('EPS integration needs the API exchange completed with your merchant credentials.');
    }

    public function verify(Invoice $invoice, Request $request): bool
    {
        return false;
    }
}
