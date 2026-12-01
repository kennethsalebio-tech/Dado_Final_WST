<?php

use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => ApiResponse::success(
    data: ['status' => 'ok'],
    message: 'RSVP Finance API is running.',
));

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
