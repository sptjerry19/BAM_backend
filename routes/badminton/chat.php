<?php

use App\Http\Controllers\Badminton\ChannelController;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

/** The shared channel, reports of its messages and their review. Messages in match rooms never come here. */
Route::prefix('badminton/channel')->middleware(['api', 'auth:api', ThrottleRequests::class.':600,1'])->group(function () {
    Route::get('/', [ChannelController::class, 'show']);
    Route::get('messages', [ChannelController::class, 'messages']);
    Route::post('messages', [ChannelController::class, 'send']);
    Route::post('messages/{message}/report', [ChannelController::class, 'report'])->whereNumber('message');
    Route::middleware('admin')->group(function () {
        Route::get('reports', [ChannelController::class, 'reports']);
        Route::patch('reports/{report}', [ChannelController::class, 'review'])->whereNumber('report');
    });
});
