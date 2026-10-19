<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage on a route: ->middleware('role:counsellor') or 'role:moderator,admin'.
 * SECURITY: checked on the server for every request, so typing the URL directly doesn't help.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Role::from() fails loudly on a typo like 'role:counselor', so a mistake can't silently open a page.
        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        if (! $request->user()?->hasRole(...$allowed)) {
            abort(403); // 403 = "Forbidden"
        }

        return $next($request);
    }
}