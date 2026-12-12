<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureAgencyTwoFactor;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

class TwoFactorController extends Controller
{
    public function enable(Request $request, EnableTwoFactorAuthentication $enable)
    {
        abort_if($request->user()->hasEnabledTwoFactorAuthentication(), 409, 'El segundo factor ya está activo.');
        $enable($request->user());
        $request->session()->forget('auth.two_factor_verified');

        return app(SessionController::class)->show($request);
    }

    public function qrCode(Request $request)
    {
        $user = $request->user();
        abort_unless($user->two_factor_secret && ! $user->two_factor_confirmed_at, 409);

        return response()->json(['svg' => $user->twoFactorQrCodeSvg()])->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm)
    {
        abort_if($request->user()->hasEnabledTwoFactorAuthentication(), 409);
        $data = $request->validate(['code' => ['required', 'string', 'digits:6']]);
        $confirm($request->user(), $data['code']);
        EnsureAgencyTwoFactor::markVerified($request);

        return app(SessionController::class)->show($request);
    }

    public function recoveryCodes(Request $request)
    {
        $this->requireVerified($request);

        return response()->json($request->user()->recoveryCodes())->header('Cache-Control', 'no-store');
    }

    public function regenerate(Request $request, GenerateNewRecoveryCodes $generate)
    {
        $this->requireVerified($request);
        $generate($request->user());

        return $this->recoveryCodes($request);
    }

    public function disable(Request $request, DisableTwoFactorAuthentication $disable)
    {
        if ($request->user()->hasEnabledTwoFactorAuthentication()) {
            $this->requireVerified($request);
        }
        $disable($request->user());
        $request->session()->forget('auth.two_factor_verified');

        return app(SessionController::class)->show($request);
    }

    private function requireVerified(Request $request): void
    {
        abort_unless($request->user()->hasEnabledTwoFactorAuthentication() && EnsureAgencyTwoFactor::verified($request), 423,
            'Inicia sesión y completa el segundo factor.');
    }
}
