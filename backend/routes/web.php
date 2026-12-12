<?php

use App\Http\Controllers\SessionController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Middleware\EnsureAgency;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;

Route::post('/api/login', [AuthenticatedSessionController::class, 'store'])->middleware(['guest:web', 'throttle:5,1']);
Route::post('/api/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])
    ->middleware(['guest:web', 'throttle:5,1,two-factor']);
Route::post('/api/login/cancel', [SessionController::class, 'destroy']);
Route::post('/api/logout', [SessionController::class, 'destroy'])->middleware('auth');

Route::middleware(['auth', EnsureAgency::class, 'throttle:10,1,two-factor-settings'])->group(function () {
    Route::post('/api/confirm-password', [ConfirmablePasswordController::class, 'store']);
    Route::middleware('password.confirm')->group(function () {
        Route::post('/api/two-factor', [TwoFactorController::class, 'enable']);
        Route::get('/api/two-factor/qr-code', [TwoFactorController::class, 'qrCode']);
        Route::post('/api/two-factor/confirm', [TwoFactorController::class, 'confirm']);
        Route::get('/api/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes']);
        Route::post('/api/two-factor/recovery-codes', [TwoFactorController::class, 'regenerate']);
        Route::delete('/api/two-factor', [TwoFactorController::class, 'disable']);
    });
});

Route::get('/', function () {
    return view('welcome');
});
