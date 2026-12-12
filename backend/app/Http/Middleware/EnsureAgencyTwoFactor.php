<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureAgencyTwoFactor
{
    public static function verified(Request $request): bool
    {
        $user = $request->user();
        if ($user->role !== User::AGENCY || ! $user->two_factor_secret) {
            return true;
        }

        return $user->hasEnabledTwoFactorAuthentication()
            && $request->hasSession()
            && hash_equals(hash('sha256', $user->two_factor_secret), (string) $request->session()->get('auth.two_factor_verified'));
    }

    public static function markVerified(Request $request): void
    {
        $request->session()->put('auth.two_factor_verified', hash('sha256', $request->user()->two_factor_secret));
    }

    public function handle(Request $request, Closure $next)
    {
        abort_unless(self::verified($request), 423, 'Completa el segundo factor antes de acceder a las campañas.');

        return $next($request);
    }
}
