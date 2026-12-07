<?php

namespace App\Http\Controllers\Api\ContentStudio;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Http\Requests\ContentStudio\DraftSettingsRequest;
use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentSetting;
use App\Services\ContentStudio\Ops\AutomationGate;
use App\Services\ContentStudio\Ops\DraftSettings;
use App\Models\ContentStudio\ContentPipelineStep;
use App\Models\ContentStudio\ContentProviderCredential;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;


class SettingsController extends Controller
{
    public function __invoke(AutomationGate $gate, DraftSettings $settings): JsonResponse
    {
        $channel = ContentChannel::default();

        return ApiResponse::success([
            'channel' => $channel->only(['platform', 'handle', 'timezone']),
            'flags' => [
                'enabled' => (bool) config('content-studio.enabled'),
                'autopublish_enabled' => (bool) config('content-studio.autopublish_enabled'),
                'schedule_scope' => config('content-studio.schedule_scope'),
            ],
            'automation' => [
                'paused' => $gate->isPaused(),
                'env_locked' => (bool) config('content-studio.automation_paused'),
                'details' => ContentSetting::where('channel_id', $channel->id)->where('key', AutomationGate::SETTING_KEY)->value('value_json'),
            ],
            'defaults' => $settings->get($channel),
            'health' => [
                'scheduler_tick_at' => Cache::get('content-studio:scheduler-tick'),
                'worker_step_at' => $this->timestamp(ContentPipelineStep::max('heartbeat_at')),
                'media_step_at' => $this->timestamp(ContentPipelineStep::whereIn('step_name', ['render', 'transcribe'])->max('heartbeat_at')),
                'render_driver' => config('content-studio.render.driver'),
                'tiktok_connected' => ContentProviderCredential::where('channel_id', $channel->id)
                    ->where('provider', 'tiktok')->where('refresh_expires_at', '>', now())->exists(),
            ],
            'queues' => config('content-studio.queues'),
            'steps' => config('content-studio.steps'),
        ]);
    }

    private function timestamp(?string $value): ?string
    {
        return $value === null ? null : Carbon::parse($value, config('app.timezone'))->toIso8601String();
    }

    public function update(DraftSettingsRequest $request, DraftSettings $settings): JsonResponse
    {
        return ApiResponse::success($settings->update(
            ContentChannel::default(), $request->validated('defaults'), 'admin:'.auth('api')->id(),
        ));
    }
}
