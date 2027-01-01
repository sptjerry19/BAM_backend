<?php

use App\Http\Controllers\Badminton\BotBootstrapController;
use App\Http\Controllers\Badminton\EconomyController;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

/** Wallet, shop, rewards, quests, events. */
Route::prefix('badminton')->middleware('api')->group(function () {
    // From the match server, not from players: signed instead of signed in.
    Route::post('match-reports', [EconomyController::class, 'match']);
    Route::post('bot-bootstrap', BotBootstrapController::class)->middleware(ThrottleRequests::class.':10,1,badminton-bots');

    Route::middleware(['auth:api', ThrottleRequests::class.':120,1,badminton-economy'])->group(function () {
        Route::get('economy', [EconomyController::class, 'show']);
        Route::post('purchases', [EconomyController::class, 'buy']);
        Route::put('outfit', [EconomyController::class, 'wear']);
        Route::post('quests/{quest}/claim', [EconomyController::class, 'claimQuest'])->whereIn('quest', array_keys(config('badminton_economy.quests')));
        Route::post('mails/{mail}/claim', [EconomyController::class, 'claimMail'])->whereNumber('mail');
        Route::post('events/{event}/join', [EconomyController::class, 'join']);
    });
});
