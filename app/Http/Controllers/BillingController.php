<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Plan;
use App\Services\Billing\BillingService;
use App\Services\Billing\GatewayManager;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(
        private BillingService $billing,
        private GatewayManager $gateways,
    ) {}

    /** Create an invoice and start payment (gateway redirect, or manual). */
    public function checkout(Request $request)
    {
        $enabledKeys = array_keys($this->gateways->enabled());

        $data = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'months' => 'required|integer|min:1|max:60',
            'gateway' => 'required|string|in:manual,'.implode(',', $enabledKeys ?: ['manual']),
            'payment_note' => 'nullable|string|max:255',
        ]);

        $company = $request->user()->company;
        $plan = Plan::findOrFail($data['plan_id']);
        $gateway = $this->gateways->get($data['gateway']);
        $useGateway = $gateway && $gateway->enabled() ? $gateway->key() : 'manual';

        $invoice = $this->billing->createInvoice($company, $plan, (int) $data['months'], $useGateway, $request->user()->id);

        if ($useGateway !== 'manual') {
            try {
                return redirect()->away($gateway->createSession($invoice));
            } catch (\Throwable $e) {
                $invoice->update(['status' => 'failed']);

                return redirect()->route('billing.index')->with('error', 'Payment gateway error: '.$e->getMessage());
            }
        }

        $invoice->update(['payment_note' => $data['payment_note'] ?? null]);

        return redirect()->route('billing.index')->with('billing', 'Invoice '.$invoice->number.' created. Your payment will be confirmed shortly after we verify it.');
    }

    /** Gateway success redirect — resolve the gateway from the invoice and verify. */
    public function success(Request $request)
    {
        $invoice = Invoice::where('tran_id', $request->input('tran_id'))->first();

        if ($invoice && ($gw = $this->gateways->get($invoice->gateway)) && $gw->verify($invoice, $request)) {
            $this->billing->markPaid($invoice, $invoice->gateway_ref);

            return redirect()->route('billing.index')->with('billing', 'Payment received — your subscription is active. Thank you!');
        }

        return redirect()->route('billing.index')->with('error', 'We could not verify the payment. If money was deducted, contact support.');
    }

    public function fail(Request $request)
    {
        Invoice::where('tran_id', $request->input('tran_id'))->where('status', 'pending')->update(['status' => 'failed']);

        return redirect()->route('billing.index')->with('error', 'Payment failed. Please try again.');
    }

    public function cancel(Request $request)
    {
        Invoice::where('tran_id', $request->input('tran_id'))->where('status', 'pending')->update(['status' => 'cancelled']);

        return redirect()->route('billing.index')->with('billing', 'Payment cancelled.');
    }

    /** Server-to-server IPN (no session). */
    public function ipn(Request $request)
    {
        $invoice = Invoice::where('tran_id', $request->input('tran_id'))->first();

        if ($invoice && ($gw = $this->gateways->get($invoice->gateway)) && $gw->verify($invoice, $request)) {
            $this->billing->markPaid($invoice, $invoice->gateway_ref);
        }

        return response('OK');
    }
}
