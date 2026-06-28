<?php

namespace App\Services\Billing;

use App\Services\Billing\Contracts\PaymentGateway;

/**
 * Registry of subscription payment gateways. The billing UI lists the enabled
 * ones; the controller resolves the right gateway by key for an invoice.
 */
class GatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $gateways;

    public function __construct(
        StripeGateway $stripe,
        SslCommerzGateway $sslcommerz,
        BkashGateway $bkash,
        NagadGateway $nagad,
        EpsGateway $eps,
    ) {
        foreach ([$stripe, $sslcommerz, $bkash, $nagad, $eps] as $g) {
            $this->gateways[$g->key()] = $g;
        }
    }

    public function get(string $key): ?PaymentGateway
    {
        return $this->gateways[$key] ?? null;
    }

    /** @return array<string, PaymentGateway> */
    public function all(): array
    {
        return $this->gateways;
    }

    /** @return array<string, PaymentGateway> only gateways with credentials configured */
    public function enabled(): array
    {
        return array_filter($this->gateways, fn (PaymentGateway $g) => $g->enabled());
    }
}
