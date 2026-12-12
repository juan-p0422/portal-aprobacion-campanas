<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureAgency
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()->role === User::AGENCY, 403);

        return $next($request);
    }
}
