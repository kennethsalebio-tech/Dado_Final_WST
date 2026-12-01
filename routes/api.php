<?php

use App\Http\Controllers\Api\EventController;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix(config('api.version'))->group(function () {
    Route::get('/ping', fn () => ApiResponse::success(
        data: [
            'status' => 'ok',
            'version' => config('api.version'),
        ],
        message: 'RSVP Finance API is running.',
    ));

    Route::apiResource('events', EventController::class)->only(['index', 'show']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum');
});
