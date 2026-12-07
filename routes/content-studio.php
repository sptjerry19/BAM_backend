<?php

use App\Http\Controllers\Api\ContentStudio\AnalyticsController;
use App\Http\Controllers\Api\ContentStudio\AutomationController;
use App\Http\Controllers\Api\ContentStudio\CalendarController;
use App\Http\Controllers\Api\ContentStudio\ContentItemController;
use App\Http\Controllers\Api\ContentStudio\DraftController;
use App\Http\Controllers\Api\ContentStudio\OverviewController;
use App\Http\Controllers\Api\ContentStudio\PipelineRunController;
use App\Http\Controllers\Api\ContentStudio\PublicationController;
use App\Http\Controllers\Api\ContentStudio\PublicationMediaController;
use App\Http\Controllers\Api\ContentStudio\ReviewController;
use App\Http\Controllers\Api\ContentStudio\SettingsController;
use App\Http\Controllers\Api\ContentStudio\SourceController;
use App\Http\Controllers\Api\ContentStudio\TikTokController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| JBAM AI Content Studio — admin API (reading, review decisions, pause/resume)
|--------------------------------------------------------------------------
| Loaded from routes/api.php, so the `api` prefix and middleware group apply.
| Admin only. The endpoints stay reachable while CONTENT_STUDIO_ENABLED=false
| so the dashboard can show that the module is switched off.
*/
// Public by necessity. TikTok redirects the browser to the callback (authorised by a one-time
// state) and pulls media of a post in flight (authorised by a signed, expiring path).
Route::get('content-studio/tiktok/callback', [TikTokController::class, 'callback']);
Route::get('content-media/{publication}/{file}', PublicationMediaController::class)
    ->whereNumber('publication')->where('file', '[0-9]{2}\.jpg|video\.mp4')
    ->middleware('signed:relative')->name('content-studio.media');

Route::middleware(['auth:api', 'admin'])->prefix('admin/content-studio')->group(function () {
    Route::get('overview', OverviewController::class);

    Route::get('calendar', CalendarController::class);

    Route::get('contents', [ContentItemController::class, 'index']);
    Route::post('contents', [DraftController::class, 'store']);
    Route::patch('contents/{item}', [DraftController::class, 'update'])->whereNumber('item');
    Route::get('contents/{item}', [ContentItemController::class, 'show'])->whereNumber('item');

    // review screen and the decisions a person can take; none of them posts anything
    Route::get('contents/{item}/review', [ReviewController::class, 'show'])->whereNumber('item');
    Route::get('contents/{item}/slides/{index}', [ReviewController::class, 'slide'])->whereNumber(['item', 'index']);
    Route::get('contents/{item}/video', [ReviewController::class, 'video'])->whereNumber('item');
    Route::post('contents/{item}/approve', [ReviewController::class, 'approve'])->whereNumber('item');
    Route::post('contents/{item}/retry', [ReviewController::class, 'retry'])->whereNumber('item');
    Route::post('contents/{item}/cancel', [ReviewController::class, 'cancel'])->whereNumber('item');

    Route::get('sources', [SourceController::class, 'index']);
    Route::post('sources', [SourceController::class, 'store']);
    Route::post('sources/{source}/media', [SourceController::class, 'media'])->whereNumber('source')->middleware('throttle:8,1');
    // the only way rights change: by an admin, with evidence, audited
    Route::patch('sources/{source}/rights', [SourceController::class, 'rights'])->whereNumber('source');

    Route::get('pipeline-runs', [PipelineRunController::class, 'index']);
    Route::get('pipeline-runs/{run}', [PipelineRunController::class, 'show'])->whereUuid('run');

    // publishing: every post needs a person's consent; nothing is posted automatically
    Route::get('tiktok', [TikTokController::class, 'show']);
    Route::post('tiktok/connect', [TikTokController::class, 'connect']);
    Route::delete('tiktok', [TikTokController::class, 'disconnect']);
    Route::get('contents/{item}/publish', [PublicationController::class, 'preview'])->whereNumber('item');
    Route::post('contents/{item}/publications', [PublicationController::class, 'store'])->whereNumber('item');
    Route::post('contents/{item}/publications/manual', [PublicationController::class, 'manual'])->whereNumber('item');
    Route::get('publications', [PublicationController::class, 'index']);
    Route::post('publications/{publication}/cancel', [PublicationController::class, 'cancel'])->whereNumber('publication');
    Route::post('publications/{publication}/resolve', [PublicationController::class, 'resolve'])->whereNumber('publication');
    Route::post('publications/{publication}/metrics', [PublicationController::class, 'metrics'])->whereNumber('publication');
    Route::get('analytics', AnalyticsController::class);

    Route::get('settings', SettingsController::class);
    Route::patch('settings', [SettingsController::class, 'update']);

    Route::post('automation/pause', [AutomationController::class, 'pause']);
    Route::post('automation/resume', [AutomationController::class, 'resume']);
});
