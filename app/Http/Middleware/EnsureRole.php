<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();
        abort_unless($user && ($role === 'admin' ? $user->isAdmin() : $user->isEditor()), 403);

        return $next($request);
    }
}
