<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignStatusController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\EnsureAgencyTwoFactor;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/ready', ReadinessController::class);

Route::get('/user', [SessionController::class, 'show'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', EnsureAgencyTwoFactor::class])->group(function () {
    Route::get('/clients', [CampaignController::class, 'clients']);
    Route::get('/campaigns', [CampaignController::class, 'index']);
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show']);
    Route::post('/campaigns', [CampaignController::class, 'store']);
    Route::patch('/campaigns/{campaign}', [CampaignController::class, 'update']);
    Route::post('/campaigns/{campaign}/submit', [CampaignStatusController::class, 'submit']);
    Route::post('/campaigns/{campaign}/request-changes', [CampaignStatusController::class, 'requestChanges']);
    Route::post('/campaigns/{campaign}/approve', [CampaignStatusController::class, 'approve']);
});
