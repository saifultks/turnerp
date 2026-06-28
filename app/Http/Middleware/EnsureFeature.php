<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks routes for features the tenant's plan does not include, so the sidebar
 * and the URL stay in sync — hiding a nav item is not enough on its own.
 *
 * Two modes:
 *  - explicit:  ->middleware('feature:pos')
 *  - automatic: appended to the web group with no argument, where the feature is
 *    derived from the current route-name prefix (pos.*, b2b.*, finance.*, …).
 */
class EnsureFeature
{
    /** Route-name prefix => gateable feature key. */
    private const ROUTE_MAP = [
        'pos.' => 'pos',
        'b2b.' => 'b2b',
        'courier.' => 'courier',
        'returns.' => 'returns',
        'finance.' => 'finance',
        'marketing.' => 'marketing',
        'reports.' => 'reports',
        'purchases.' => 'purchases',
        'settings.integrations' => 'integrations',
    ];

    public function handle(Request $request, Closure $next, ?string $feature = null): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $feature ??= $this->featureForRoute($request->route()?->getName());

        if ($feature && ! $user->canUseFeature($feature)) {
            abort(403, 'This feature is not included in your current plan.');
        }

        return $next($request);
    }

    private function featureForRoute(?string $name): ?string
    {
        if (! $name) {
            return null;
        }

        foreach (self::ROUTE_MAP as $prefix => $feature) {
            if (str_starts_with($name, $prefix)) {
                return $feature;
            }
        }

        return null;
    }
}
