<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-API-Key') ?? $request->bearerToken();

        // No tenancy yet, so the global company scope is skipped and we can
        // locate the key across companies, then bind the request to its company.
        $key = $token ? ApiKey::where('token', $token)->where('is_active', true)->first() : null;

        if (! $key) {
            return response()->json(['message' => 'Invalid or missing API key.'], 401);
        }

        Tenancy::set($key->company_id);
        $key->forceFill(['last_used_at' => now()])->saveQuietly();

        return $next($request);
    }
}
