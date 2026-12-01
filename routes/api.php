<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix(config('api.version'))->group(function () {
    Route::get('/ping', fn () => ApiResponse::success(
        data: [
            'status' => 'ok',
            'version' => config('api.version'),
        ],
        message: 'RSVP Finance API is running.',
    ));

    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:jwt')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/refresh', [AuthController::class, 'refresh']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::apiResource('events', EventController::class)->only(['index', 'show']);
    });
});
