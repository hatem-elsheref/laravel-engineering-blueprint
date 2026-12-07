<?php

namespace Best\Blueprint\Http\Middleware;

use Best\Blueprint\Features\FeatureManager;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "feature:<key>[,<key>...]": 403 unless every listed feature is enabled for the current tenant.
 */
final class EnsureFeatureEnabled
{
    public function __construct(private readonly FeatureManager $features) {}

    public function handle(Request $request, Closure $next, string ...$keys): Response
    {
        // A bare "feature" would let every request through; that is a route definition mistake.
        if ($keys === []) {
            throw new InvalidArgumentException('The feature middleware needs at least one key, e.g. feature:orders.');
        }

        // feature:orders,reports requires every listed feature; none may be ignored.
        foreach ($keys as $key) {
            if (! $this->features->enabled($key)) {
                abort(403, __('This feature is not enabled.'));
            }
        }

        return $next($request);
    }
}
