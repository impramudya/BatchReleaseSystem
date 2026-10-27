<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        $userRole = $user->role;

        // System Administrator & Super Admin have implicit superuser access
        if (in_array($userRole, ['System Administrator', 'Super Admin'], true)) {
            return $next($request);
        }

        // Check if user has any of the required roles
        if (in_array($userRole, $roles, true)) {
            return $next($request);
        }

        abort(403, 'Unauthorized access: your role does not have permission for this module.');
    }
}
