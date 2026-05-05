<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenancy;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenantBySiteKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $siteKey = $request->header('X-Site-Key');

        if (! $siteKey) {
            return response()->json(['error' => 'Missing X-Site-Key header'], 400);
        }

        $tenant = Tenant::where('site_key', $siteKey)->first();

        if (! $tenant) {
            return response()->json(['error' => 'Invalid site key'], 404);
        }

        // Initialize tenancy
        tenancy()->initialize($tenant);

        return $next($request);
    }
}
