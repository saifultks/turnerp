<?php

return [
    // Base SaaS domain, e.g. "dtexerp.com". When set, tenants are resolved from
    // the request host: {subdomain}.dtexerp.com or a verified custom domain.
    // Leave blank to run the app on a single domain (no host-based routing).
    'domain' => env('PLATFORM_DOMAIN', ''),
];
