<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// A stale dashboard tab must never fetch or mutate another signed-in account's data.
class EnsureNotesUser
{
    public function handle(Request $request, Closure $next)
    {
        $expected = $request->header('X-Notes-User');
        if ($expected !== null && $expected !== (string) $request->user()?->id) {
            abort(401, 'Account changed. Reload and sign in.');
        }
        return $next($request);
    }
}
