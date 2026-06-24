<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isPlatformAdmin() && $user->company && ! $user->company->is_active) {
            if ($request->is('logout') || $request->is('stop-impersonating')) {
                return $next($request);
            }

            abort(403, 'This account has been suspended. Please contact support.');
        }

        return $next($request);
    }
}
