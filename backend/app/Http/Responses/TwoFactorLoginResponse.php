<?php

namespace App\Http\Responses;

use App\Http\Controllers\SessionController;
use App\Http\Middleware\EnsureAgencyTwoFactor;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function toResponse($request)
    {
        EnsureAgencyTwoFactor::markVerified($request);

        return app(SessionController::class)->show($request);
    }
}
