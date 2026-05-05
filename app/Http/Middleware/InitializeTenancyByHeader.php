<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenancy;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InitializeTenancyByHeader
{
    public function __construct(protected Tenancy $tenancy) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $siteKey = $request->header('X-Site-Key');

        if (! $siteKey) {
            throw new HttpException(401, 'X-Site-Key header is required.');
        }

        $tenant = Tenant::where('site_key', $siteKey)->firstOrFail();
        $this->tenancy->initialize($tenant);

        return $next($request);
    }
}
