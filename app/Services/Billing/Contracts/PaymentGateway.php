<?php

namespace App\Services\Billing\Contracts;

use App\Models\Invoice;
use Illuminate\Http\Request;

/**
 * A subscription payment gateway. Each implementation turns a pending Invoice
 * into a hosted-payment redirect and later confirms whether that payment
 * succeeded, so the BillingController and BillingService stay gateway-agnostic.
 */
interface PaymentGateway
{
    /** Stable machine key, e.g. 'stripe', 'sslcommerz', 'bkash'. */
    public function key(): string;

    /** Human label shown in the billing UI. */
    public function label(): string;

    /** True when the required credentials are configured. */
    public function enabled(): bool;

    /**
     * Start a payment for the invoice and return the URL to redirect the buyer to.
     *
     * @throws \RuntimeException on a configuration or API error
     */
    public function createSession(Invoice $invoice): string;

    /**
     * Confirm — from the gateway's success/IPN callback — that the invoice was
     * actually paid. Must be safe to call server-side without a session.
     */
    public function verify(Invoice $invoice, Request $request): bool;
}
