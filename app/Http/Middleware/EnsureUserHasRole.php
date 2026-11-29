<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        $hasAccess = method_exists($user, 'hasAnyRole')
            ? $user->hasAnyRole($roles)
            : in_array($user->role, $roles, true);

        if (!$hasAccess) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}