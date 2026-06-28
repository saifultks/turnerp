<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Services\Billing\Contracts\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SslCommerzGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'sslcommerz';
    }

    public function label(): string
    {
        return 'SSLCommerz';
    }

    public function enabled(): bool
    {
        return filled(config('sslcommerz.store_id')) && filled(config('sslcommerz.store_password'));
    }

    /** Confirm a completed payment from the success/IPN callback. */
    public function verify(Invoice $invoice, Request $request): bool
    {
        $valId = $request->input('val_id');

        return $valId && $this->validatePayment($valId);
    }

    private function baseUrl(): string
    {
        return config('sslcommerz.sandbox')
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    /**
     * Create a payment session and return the gateway redirect URL.
     *
     * @throws \RuntimeException
     */
    public function createSession(Invoice $invoice): string
    {
        $company = $invoice->company;

        $response = Http::asForm()->post($this->baseUrl().'/gwprocess/v4/api.php', [
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'total_amount' => (float) $invoice->amount,
            'currency' => 'BDT',
            'tran_id' => $invoice->tran_id,
            'success_url' => route('billing.success'),
            'fail_url' => route('billing.fail'),
            'cancel_url' => route('billing.cancel'),
            'ipn_url' => route('billing.ipn'),
            'cus_name' => $company->name,
            'cus_email' => $company->email ?: 'billing@'.($company->slug ?? 'tenant').'.local',
            'cus_phone' => $company->phone ?: '01700000000',
            'product_name' => ($invoice->plan?->name ?? 'Subscription').' ('.$invoice->months.' month)',
            'product_category' => 'subscription',
            'product_profile' => 'non-physical-goods',
            'shipping_method' => 'NO',
        ]);

        $data = $response->json();
        if (($data['status'] ?? '') === 'SUCCESS' && ! empty($data['GatewayPageURL'])) {
            return $data['GatewayPageURL'];
        }

        throw new \RuntimeException($data['failedreason'] ?? 'Could not start SSLCommerz session.');
    }

    /** Server-side validation of a completed payment via the validator API. */
    public function validatePayment(string $valId): bool
    {
        $response = Http::get($this->baseUrl().'/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'format' => 'json',
        ]);

        $status = $response->json('status');

        return in_array($status, ['VALID', 'VALIDATED'], true);
    }
}
