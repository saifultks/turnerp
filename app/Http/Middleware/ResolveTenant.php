<?php

namespace App\Http\Middleware;

use App\Services\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private TenantResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $result = $this->resolver->byHost($request->getHost());

        // Always bind so app('currentTenant') is safe to read in views.
        app()->instance('currentTenant', $result['company']);

        // Single-domain mode or the platform base host: no host-based locking.
        if (in_array($result['mode'], ['disabled', 'platform'], true)) {
            return $next($request);
        }

        // Host looks like a tenant site but matches none.
        if ($result['mode'] === 'unknown') {
            abort(404, 'This site is not configured.');
        }

        $company = $result['company'];

        // A logged-in user must belong to this host's tenant (platform admins excepted).
        $user = $request->user();
        if ($user && ! $user->isPlatformAdmin() && $user->company_id !== $company->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
