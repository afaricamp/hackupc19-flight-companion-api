<?php

use App\Http\Controllers\GameController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RankingController;
use App\Http\Middleware\AuthenticateBoardingPass;
use Illuminate\Support\Facades\Route;

Route::prefix('v2')->name('api.v2.')->group(function () {
    Route::post('login', LoginController::class)
        ->middleware('throttle:login')
        ->name('login');

    Route::post('games', [GameController::class, 'store'])
        ->middleware(AuthenticateBoardingPass::class)
        ->name('games.store');

    Route::get('flights/{flight}/users/{user}/games', [GameController::class, 'index'])
        ->whereNumber(['flight', 'user'])
        ->name('flights.users.games');

    Route::get('flights/{flight}/ranking', [RankingController::class, 'flight'])
        ->whereNumber('flight')
        ->name('flights.ranking');

    Route::get('airports/{airport}/ranking', [RankingController::class, 'airport'])
        ->whereNumber('airport')
        ->name('airports.ranking');
});
