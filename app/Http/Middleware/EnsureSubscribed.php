<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscribed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isPlatformAdmin() && $user->company) {
            // Always-allowed escape routes so a blocked user can still leave / view status.
            if ($request->is('subscription', 'billing', 'billing/*', 'logout', 'stop-impersonating', 'up')) {
                return $next($request);
            }

            if (! $user->company->subscribed()) {
                return redirect()->route('subscription.blocked');
            }
        }

        return $next($request);
    }
}
