<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContributionController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\GuestController;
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

    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware('auth:jwt')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    Route::middleware(['auth:jwt', 'abilities:events:read'])->group(function () {
        Route::apiResource('events', EventController::class)->only(['index', 'show']);

        Route::apiResource('events.guests', GuestController::class)
            ->only(['index', 'show'])
            ->scoped();

        Route::apiResource('events.expenses', ExpenseController::class)
            ->only(['index', 'show'])
            ->scoped();

        Route::apiResource('events.contributions', ContributionController::class)
            ->only(['index', 'show'])
            ->scoped();
    });

    Route::middleware(['auth:jwt', 'abilities:events:write'])->group(function () {
        Route::apiResource('events', EventController::class)->only(['store', 'destroy']);

        Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
        Route::patch('/events/{event}', [EventController::class, 'update'])->name('events.patch');

        Route::apiResource('events.guests', GuestController::class)
            ->only(['store', 'destroy'])
            ->scoped();

        Route::put('/events/{event}/guests/{guest}', [GuestController::class, 'update'])
            ->name('events.guests.update')
            ->scopeBindings();
        Route::patch('/events/{event}/guests/{guest}', [GuestController::class, 'update'])
            ->name('events.guests.patch')
            ->scopeBindings();

        Route::apiResource('events.expenses', ExpenseController::class)
            ->only(['store', 'destroy'])
            ->scoped();

        Route::put('/events/{event}/expenses/{expense}', [ExpenseController::class, 'update'])
            ->name('events.expenses.update')
            ->scopeBindings();
        Route::patch('/events/{event}/expenses/{expense}', [ExpenseController::class, 'update'])
            ->name('events.expenses.patch')
            ->scopeBindings();

        Route::apiResource('events.contributions', ContributionController::class)
            ->only(['store', 'destroy'])
            ->scoped();

        Route::put('/events/{event}/contributions/{contribution}', [ContributionController::class, 'update'])
            ->name('events.contributions.update')
            ->scopeBindings();
        Route::patch('/events/{event}/contributions/{contribution}', [ContributionController::class, 'update'])
            ->name('events.contributions.patch')
            ->scopeBindings();
    });
});
