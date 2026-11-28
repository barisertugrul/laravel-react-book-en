<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens a route to certain roles only:
 *   Route::middleware('role:admin')
 *   Route::middleware('role:admin,technician')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array($request->user()?->role->value, $roles, true), 403, 'You don\'t have access to this page.');

        return $next($request);
    }
}
