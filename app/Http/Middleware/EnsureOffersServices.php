<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks individual accounts that have not turned on service-provider tools.
 *
 * Browsing and booking other people's services stays open to every individual.
 * Creating a service, editing a portfolio, or opening the provider dashboard
 * requires offers_services, because those actions change what the public sees.
 */
class EnsureOffersServices
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->offersServices()) {
            abort(403, 'Turn on service provider tools before managing services.');
        }

        return $next($request);
    }
}
