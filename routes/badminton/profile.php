<?php

use App\Http\Controllers\Badminton\PlayerController;
use App\Services\Badminton\PlayerService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

/** Game profile, presence. */
Route::prefix('badminton')->middleware(['api', ThrottleRequests::class.':600,1', 'auth:api'])->group(function () {
    Route::get('players/{user}', [PlayerController::class, 'show'])->whereNumber('user');
    Route::put('players/{user}', [PlayerController::class, 'update'])->whereNumber('user');
    Route::get('people/{list}', [PlayerController::class, 'people'])->whereIn('list', PlayerService::LISTS);
    Route::put('presence', [PlayerController::class, 'beat']);
});
