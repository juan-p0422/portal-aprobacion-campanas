<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureAgencyTwoFactor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SessionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(array_merge($user->toArray(), [
            'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
            'two_factor_setup_pending' => (bool) $user->two_factor_secret && ! $user->two_factor_confirmed_at,
            'two_factor_verified' => EnsureAgencyTwoFactor::verified($request),
        ]))->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
