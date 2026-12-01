<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContributionController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\GuestController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserEventController;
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

        Route::middleware('abilities:events:read')->group(function () {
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

            Route::get('/users/{user}/events', [UserEventController::class, 'index'])
                ->name('users.events.index');
            Route::get('/users/{user}/events/{event}', [UserEventController::class, 'show'])
                ->name('users.events.show')
                ->scopeBindings();
        });

        Route::middleware('abilities:users:manage')->group(function () {
            Route::apiResource('users', UserController::class);
        });

        Route::post('/events', [EventController::class, 'store'])
            ->name('events.store')
            ->middleware('abilities:events:create');
        Route::put('/events/{event}', [EventController::class, 'update'])
            ->name('events.update')
            ->middleware('abilities:events:update');
        Route::patch('/events/{event}', [EventController::class, 'update'])
            ->name('events.patch')
            ->middleware('abilities:events:update');
        Route::delete('/events/{event}', [EventController::class, 'destroy'])
            ->name('events.destroy')
            ->middleware('abilities:events:delete');

        Route::post('/events/{event}/guests', [GuestController::class, 'store'])
            ->name('events.guests.store')
            ->scopeBindings()
            ->middleware('abilities:guests:manage');
        Route::put('/events/{event}/guests/{guest}', [GuestController::class, 'update'])
            ->name('events.guests.update')
            ->scopeBindings()
            ->middleware('abilities:guests:manage');
        Route::patch('/events/{event}/guests/{guest}', [GuestController::class, 'update'])
            ->name('events.guests.patch')
            ->scopeBindings()
            ->middleware('abilities:guests:manage');
        Route::delete('/events/{event}/guests/{guest}', [GuestController::class, 'destroy'])
            ->name('events.guests.destroy')
            ->scopeBindings()
            ->middleware('abilities:guests:manage');

        Route::post('/events/{event}/expenses', [ExpenseController::class, 'store'])
            ->name('events.expenses.store')
            ->scopeBindings()
            ->middleware('abilities:expenses:manage');
        Route::put('/events/{event}/expenses/{expense}', [ExpenseController::class, 'update'])
            ->name('events.expenses.update')
            ->scopeBindings()
            ->middleware('abilities:expenses:manage');
        Route::patch('/events/{event}/expenses/{expense}', [ExpenseController::class, 'update'])
            ->name('events.expenses.patch')
            ->scopeBindings()
            ->middleware('abilities:expenses:manage');
        Route::delete('/events/{event}/expenses/{expense}', [ExpenseController::class, 'destroy'])
            ->name('events.expenses.destroy')
            ->scopeBindings()
            ->middleware('abilities:expenses:manage');

        Route::post('/events/{event}/contributions', [ContributionController::class, 'store'])
            ->name('events.contributions.store')
            ->scopeBindings()
            ->middleware('abilities:contributions:manage');
        Route::put('/events/{event}/contributions/{contribution}', [ContributionController::class, 'update'])
            ->name('events.contributions.update')
            ->scopeBindings()
            ->middleware('abilities:contributions:manage');
        Route::patch('/events/{event}/contributions/{contribution}', [ContributionController::class, 'update'])
            ->name('events.contributions.patch')
            ->scopeBindings()
            ->middleware('abilities:contributions:manage');
        Route::delete('/events/{event}/contributions/{contribution}', [ContributionController::class, 'destroy'])
            ->name('events.contributions.destroy')
            ->scopeBindings()
            ->middleware('abilities:contributions:manage');
    });
});
