<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Plan;
use App\Services\Billing\BillingService;
use App\Services\Billing\SslCommerzGateway;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(
        private BillingService $billing,
        private SslCommerzGateway $sslc,
    ) {}

    /** Create an invoice and start payment (gateway redirect, or manual). */
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'months' => 'required|integer|min:1|max:60',
            'gateway' => 'required|in:sslcommerz,manual',
            'payment_note' => 'nullable|string|max:255',
        ]);

        $company = $request->user()->company;
        $plan = Plan::findOrFail($data['plan_id']);
        $gateway = ($data['gateway'] === 'sslcommerz' && $this->sslc->enabled()) ? 'sslcommerz' : 'manual';

        $invoice = $this->billing->createInvoice($company, $plan, (int) $data['months'], $gateway, $request->user()->id);

        if ($gateway === 'sslcommerz') {
            try {
                return redirect()->away($this->sslc->createSession($invoice));
            } catch (\Throwable $e) {
                $invoice->update(['status' => 'failed']);

                return redirect()->route('billing.index')->with('error', 'Payment gateway error: '.$e->getMessage());
            }
        }

        // Manual: record the customer's reference; platform will confirm.
        $invoice->update(['payment_note' => $data['payment_note'] ?? null]);

        return redirect()->route('billing.index')->with('billing', 'Invoice '.$invoice->number.' created. Your payment will be confirmed shortly after we verify it.');
    }

    /** SSLCommerz success redirect (browser POST). */
    public function success(Request $request)
    {
        $invoice = Invoice::where('tran_id', $request->input('tran_id'))->first();
        $valId = $request->input('val_id');

        if ($invoice && $valId && $this->sslc->validatePayment($valId)) {
            $this->billing->markPaid($invoice, $valId);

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
        $valId = $request->input('val_id');

        if ($invoice && $valId && $this->sslc->validatePayment($valId)) {
            $this->billing->markPaid($invoice, $valId);
        }

        return response('OK');
    }
}
