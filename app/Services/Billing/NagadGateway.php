<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Services\Billing\Contracts\PaymentGateway;
use Illuminate\Http\Request;

/**
 * Nagad merchant checkout. Nagad's flow is initialize → complete with
 * RSA-signed/encrypted payloads using the merchant private key and Nagad's
 * public key. The credentials wire up here; the signing exchange must be
 * finished against your live merchant account before enabling in production.
 */
class NagadGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'nagad';
    }

    public function label(): string
    {
        return 'Nagad';
    }

    public function enabled(): bool
    {
        $c = config('billing.gateways.nagad');

        return filled($c['merchant_id'] ?? null)
            && filled($c['merchant_private_key'] ?? null)
            && filled($c['pg_public_key'] ?? null);
    }

    public function createSession(Invoice $invoice): string
    {
        throw new \RuntimeException('Nagad integration needs the signing exchange completed with your merchant credentials.');
    }

    public function verify(Invoice $invoice, Request $request): bool
    {
        return false;
    }
}
