<?php

namespace Best\Blueprint\Http\Middleware;

use Best\Blueprint\Tenancy\TenancyDetector;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Symfony\Component\HttpFoundation\Response;

/**
 * For package routes that answer on every domain (the language switch): on a tenant domain the tenant is
 * identified, as on tenant routes, so the session and settings are the tenant's; on a central domain
 * nothing happens. Without tenancy it does nothing.
 */
final class InitializeTenancyOnTenantDomains
{
    public function __construct(private readonly TenancyDetector $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tenancy->active() || in_array($request->getHost(), (array) config('tenancy.central_domains', []), true)) {
            return $next($request);
        }

        return app(InitializeTenancyByDomain::class)->handle($request, $next);
    }
}
