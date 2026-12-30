<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Penjaga backend: hanya role yang disebut di route yang boleh lewat
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (! in_array($request->user()?->role, $roles, true)) {
            abort(403, 'Anda tidak punya hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
