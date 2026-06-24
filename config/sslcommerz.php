<?php

return [
    // From your SSLCommerz merchant panel. Leave blank to disable the gateway
    // (the app then falls back to manual/offline payment).
    'store_id' => env('SSLC_STORE_ID', ''),
    'store_password' => env('SSLC_STORE_PASSWORD', ''),
    'sandbox' => (bool) env('SSLC_SANDBOX', true),
];
