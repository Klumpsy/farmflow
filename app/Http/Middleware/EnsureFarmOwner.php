<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureFarmOwner
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user->currentTeam || ! $user->hasTeamRole($user->currentTeam, 'owner')) {
            abort(403, 'You are not authorized to access the admin panel.');
        }

        return $next($request);
    }
}
