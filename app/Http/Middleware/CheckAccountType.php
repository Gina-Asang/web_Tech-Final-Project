<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware: account.type:individual or account.type:business.
 * The account type is stored on the user row and checked on the server.
 * Hiding a link in the sidebar is not enough, because someone can type the URL.
 */
class CheckAccountType
{
    public function handle(Request $request, Closure $next, string $accountType): Response
    {
        // A business must not open an individual's bookings, and the reverse is also true.
        if ($request->user()->account_type !== $accountType) {
            abort(403, 'Unauthorized access.');
        }

        return $next($request);
    }
}