<?php

namespace App\Services\ContentStudio\Ops;

use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentSetting;
use Illuminate\Support\Facades\DB;

final class DraftSettings
{
    public const KEY = 'draft_defaults';

    public function __construct(private readonly ContentEventLogger $events) {}

    public function get(ContentChannel $channel): array
    {
        $stored = ContentSetting::where('channel_id', $channel->id)->where('key', self::KEY)->first();
        return ($stored?->value_json ?? []) + ['language' => 'vi', 'slot' => 'tutorial'];
    }

    public function update(ContentChannel $channel, array $values, string $actor): array
    {
        return DB::transaction(function () use ($channel, $values, $actor) {
            ContentChannel::whereKey($channel->id)->lockForUpdate()->firstOrFail();
            $before = $this->get($channel);
            $after = $values + $before;
            ContentSetting::updateOrCreate(['channel_id' => $channel->id, 'key' => self::KEY], ['value_json' => $after]);
            $this->events->log('content.settings_updated', 'channel', $channel->id, ['before' => $before, 'after' => $after], $actor);
            return $after;
        });
    }
}
