<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps service providers out of the public marketplace search endpoints.
 *
 * Providers manage their own listings in the private workspace. Applying this
 * middleware to both web and API search routes prevents a provider from using
 * either interface to discover another provider's active service listings.
 */
class PreventServiceProviderBrowsing
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->offersServices()) {
            abort(403, 'Service providers can manage their own services but cannot browse other listings.');
        }

        return $next($request);
    }
}
