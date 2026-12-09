<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict a route group to specific roles, e.g. role:staff or role:customer.
 * The special value "backoffice" allows admins and staff with any module permission.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user, 403);

        $allowed = collect($roles)->contains(fn (string $role) => match ($role) {
            'backoffice' => $user->canAccessBackOffice(),
            'admin' => $user->isAdmin(),
            default => $user->role->value === $role,
        });

        abort_unless($allowed, 403, 'You do not have access to this area.');

        return $next($request);
    }
}
