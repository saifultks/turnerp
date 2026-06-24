<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $installed = file_exists(storage_path('app/installed'));

        if (! $installed && ! $request->is('install', 'install/*', 'up')) {
            return redirect('/install');
        }

        return $next($request);
    }
}
