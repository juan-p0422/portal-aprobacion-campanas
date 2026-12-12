<?php

namespace App\Http\Responses;

use App\Http\Controllers\SessionController;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        return app(SessionController::class)->show($request);
    }
}
