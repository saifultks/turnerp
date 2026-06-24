<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Domain;

class TenantResolver
{
    /**
     * Resolve the tenant for a request host.
     *
     * @return array{mode: string, company: ?Company}
     *                                                mode: disabled | platform | tenant | unknown
     */
    public function byHost(string $host): array
    {
        $base = strtolower((string) config('platform.domain'));
        if ($base === '') {
            return ['mode' => 'disabled', 'company' => null];
        }

        $host = strtolower(preg_replace('/:\d+$/', '', $host));

        if ($host === $base || $host === 'www.'.$base) {
            return ['mode' => 'platform', 'company' => null];
        }

        if (str_ends_with($host, '.'.$base)) {
            $sub = substr($host, 0, -(strlen($base) + 1));
            $company = Company::where('subdomain', $sub)->first();

            return ['mode' => $company ? 'tenant' : 'unknown', 'company' => $company];
        }

        $domain = Domain::with('company')->where('host', $host)->whereNotNull('verified_at')->first();

        return ['mode' => $domain ? 'tenant' : 'unknown', 'company' => $domain?->company];
    }
}
