<?php

use Illuminate\Support\Facades\Route;
use Infra\Auth\Http\Controllers\AuthController;
use Infra\Shared\Http\Controllers\OpenApiController;
use Infra\User\Http\Controllers\ProfileController;

/*
| API v1: prefix /api/v1, "api" middleware group (JSON only, throttled).
*/

Route::get('openapi.yaml', OpenApiController::class)->name('openapi');

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:auth')
        ->name('login');

    Route::post('logout', [AuthController::class, 'logout'])
        ->middleware('auth:api')
        ->name('logout');
});

Route::middleware('auth:api')->group(function (): void {
    Route::get('me', [ProfileController::class, 'show'])->name('me');
});
