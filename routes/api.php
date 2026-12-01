<?php

use App\Http\Controllers\Api\EventController;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => ApiResponse::success(
    data: ['status' => 'ok'],
    message: 'RSVP Finance API is running.',
));

Route::apiResource('events', EventController::class)->only(['index', 'show']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
