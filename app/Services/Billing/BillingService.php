<?php

namespace App\Services\Billing;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class BillingService
{
    /** Create a pending invoice for a plan renewal. */
    public function createInvoice(Company $company, Plan $plan, int $months, string $gateway = 'manual', ?int $userId = null): Invoice
    {
        return Invoice::create([
            'number' => Invoice::nextNumber(),
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'amount' => round((float) $plan->price * $months, 2),
            'months' => $months,
            'status' => 'pending',
            'gateway' => $gateway,
            'tran_id' => strtoupper(Str::random(16)),
            'user_id' => $userId,
        ]);
    }

    /** Mark an invoice paid and extend the tenant's subscription. Idempotent. */
    public function markPaid(Invoice $invoice, ?string $gatewayRef = null): void
    {
        if ($invoice->isPaid()) {
            return;
        }

        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_ref' => $gatewayRef ?? $invoice->gateway_ref,
        ]);

        $this->extendSubscription($invoice->company, $invoice->plan, $invoice->months, (float) $invoice->amount);
    }

    /** Extend (or start) a subscription — adds to the current end date if still active. */
    public function extendSubscription(Company $company, ?Plan $plan, int $months, float $amount): Subscription
    {
        $current = $company->subscription();
        $base = ($current && $current->ends_at && ! $current->ends_at->isPast())
            ? $current->ends_at->copy()
            : Carbon::now();

        return Subscription::create([
            'company_id' => $company->id,
            'plan_id' => $plan?->id,
            'status' => 'active',
            'amount' => $amount,
            'started_at' => now()->toDateString(),
            'ends_at' => $base->addMonths($months)->toDateString(),
        ]);
    }
}
