<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson() || $request->ajax()) {
                abort(401, 'Unauthenticated.');
            }
            return redirect()->guest(route('staff.login'));
        }

        $allowedRoles = [];
        foreach ($roles as $role) {
            $allowedRoles = array_merge($allowedRoles, explode('|', $role));
        }

        // Only the role the user actually logged in with (active session role)
        // grants access. Having extra Spatie roles on the same email/account
        // must not open every dashboard.
        $sessionRole = session('active_staff_role') ?: $user->role;

        if ($sessionRole && in_array($sessionRole, $allowedRoles, true)) {
            return $next($request);
        }

        abort(403, 'USER DOES NOT HAVE THE RIGHT ROLES.');
    }
}
