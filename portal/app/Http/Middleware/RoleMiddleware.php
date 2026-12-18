<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if ($request->expectsJson() || $request->ajax()) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->forget(['active_staff_role', 'staff_selected_role']);
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            abort(401, 'Your session has expired or your active role is no longer available. Please sign in again.');
        }

        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->forget(['active_staff_role', 'staff_selected_role']);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->guest(route('staff.login'))
            ->withErrors(['email' => 'Please sign in with an authorized staff role to continue.'])
            ->withCookie(\App\Http\Middleware\TokenAuth::forgetAuthCookie());
    }
}
