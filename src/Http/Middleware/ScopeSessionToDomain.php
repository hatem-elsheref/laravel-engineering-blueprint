<?php

namespace Best\Blueprint\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pushed onto the "web" group in tenant-saas. A session belongs to the tenant (or the central app)
 * where it started, whatever the session driver (a shared redis/file store would otherwise log users in
 * across tenants). The same cookie on another tenant or on the central domain is never read: its data is
 * dropped and a fresh session with a new id starts, so the visitor sees that site signed out instead of
 * being locked out until they clear their cookies.
 */
final class ScopeSessionToDomain
{
    public const KEY = '_tenant_id';

    public const CENTRAL = '__central__';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $owner = tenancy()->initialized ? (string) tenant()->getTenantKey() : self::CENTRAL;
        $session = $request->session();

        if ($session->has(self::KEY) && $session->get(self::KEY) !== $owner) {
            // migrate(false): new id without destroying the stored session, which belongs to the other site.
            $session->flush();
            $session->migrate();
        }

        if (! $session->has(self::KEY)) {
            $session->put(self::KEY, $owner);
        }

        return $next($request);
    }
}
