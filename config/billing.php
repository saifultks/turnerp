<?php

return [
    // Days before a subscription ends to auto-create the renewal invoice and
    // start sending reminder emails.
    'renewal_window_days' => (int) env('BILLING_RENEWAL_WINDOW', 7),
    'reminder_days' => [7, 3, 1],

    'gateways' => [
        // Stripe — works out of the box once the secret key is set.
        'stripe' => [
            'secret' => env('STRIPE_SECRET', ''),
            'currency' => env('STRIPE_CURRENCY', 'usd'),
        ],

        // bKash tokenized checkout (PGW).
        'bkash' => [
            'app_key' => env('BKASH_APP_KEY', ''),
            'app_secret' => env('BKASH_APP_SECRET', ''),
            'username' => env('BKASH_USERNAME', ''),
            'password' => env('BKASH_PASSWORD', ''),
            'sandbox' => (bool) env('BKASH_SANDBOX', true),
        ],

        // Nagad merchant checkout.
        'nagad' => [
            'merchant_id' => env('NAGAD_MERCHANT_ID', ''),
            'merchant_private_key' => env('NAGAD_MERCHANT_PRIVATE_KEY', ''),
            'pg_public_key' => env('NAGAD_PG_PUBLIC_KEY', ''),
            'sandbox' => (bool) env('NAGAD_SANDBOX', true),
        ],

        // EPS (eps.com.bd) merchant gateway.
        'eps' => [
            'merchant_id' => env('EPS_MERCHANT_ID', ''),
            'store_id' => env('EPS_STORE_ID', ''),
            'username' => env('EPS_USERNAME', ''),
            'password' => env('EPS_PASSWORD', ''),
            'sandbox' => (bool) env('EPS_SANDBOX', true),
        ],
    ],
];
