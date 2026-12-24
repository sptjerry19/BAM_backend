<?php

namespace App\Services\ContentStudio\Analytics;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentChannelMetric;
use App\Models\ContentStudio\ContentMetricSnapshot;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\Publishers\TikTok\TikTokAccount;
use App\Services\ContentStudio\Publishers\TikTok\TikTokApi;
use App\Services\ContentStudio\Publishers\TikTok\TikTokException;
use App\Services\ContentStudio\Publishing\ItemPublishState;

/**
 * Numbers about published posts, from TikTok when the account granted the scopes,
 * otherwise typed in by a person. An unknown number stays null.
 */
final class Metrics
{
    public function __construct(
        private readonly TikTokAccount $account,
        private readonly TikTokApi $api,
        private readonly ItemPublishState $state,
        private readonly ContentEventLogger $events,
    ) {}

    /** @return array{snapshots: int, followers: ?int, skipped: ?string} */
    public function collect(): array
    {
        $report = ['snapshots' => 0, 'followers' => null, 'skipped' => null];
        $scopes = $this->account->credential()?->scopeList() ?? [];
        if (! config('content-studio.tiktok.enabled') || array_intersect(['video.list', 'user.info.stats'], $scopes) === []) {
            return ['skipped' => 'no connected account with video.list or user.info.stats'] + $report;
        }

        try {
            $token = $this->account->accessToken();
            if (in_array('video.list', $scopes, true)) {
                $publications = ContentPublication::query()->where('status', PublicationStatus::Published->value)->whereNotNull('provider_post_id')
                    ->where('published_at', '>=', now()->subDays((int) config('content-studio.analytics.sync_days')))->get()->keyBy('provider_post_id');
                foreach ($publications->keys()->chunk(20) as $ids) {
                    foreach ($this->api->videos($token, $ids->map(fn ($id) => (string) $id)->values()->all()) as $video) {
                        $publication = $publications->get((string) ($video['id'] ?? ''));
                        if ($publication !== null) {
                            $this->record($publication, 'api', now()->startOfHour(), [
                                'views' => $video['view_count'] ?? null, 'likes' => $video['like_count'] ?? null,
                                'comments' => $video['comment_count'] ?? null, 'shares' => $video['share_count'] ?? null,
                            ]);
                            $report['snapshots']++;
                        }
                    }
                }
            }
            if (in_array('user.info.stats', $scopes, true)) {
                $followers = $this->api->user($token, ['follower_count'])['follower_count'] ?? null;
                if ($followers !== null) {
                    $this->channelDay((int) $followers);
                    $report['followers'] = (int) $followers;
                }
            }
        } catch (TikTokException $e) {
            $this->events->log('metrics.failed', payload: ['code' => $e->errorCode]);

            return ['skipped' => $e->getMessage()] + $report;
        }

        return $report;
    }

    /** @param array<string, mixed> $values */
    public function record(ContentPublication $publication, string $source, \DateTimeInterface $at, array $values): ContentMetricSnapshot
    {
        $snapshot = ContentMetricSnapshot::updateOrCreate(
            ['publication_id' => $publication->id, 'captured_at' => $at],
            ['source' => $source] + array_intersect_key($values, array_flip(['views', 'likes', 'comments', 'shares', 'profile_views', 'avg_watch_seconds', 'completion_rate'])),
        );
        $item = $publication->item;
        if ($item->status === ContentStatus::Published) {
            $this->state->follow($item, [ContentStatus::Measured]);
        }

        return $snapshot;
    }

    private function channelDay(int $followers): void
    {
        $channel = ContentChannel::default();
        $today = now((string) config('content-studio.timezone'))->toDateString();
        $previous = ContentChannelMetric::query()->where('channel_id', $channel->id)->whereDate('date', '<', $today)
            ->whereNotNull('followers')->orderByDesc('date')->first();
        $row = ContentChannelMetric::query()->where('channel_id', $channel->id)->whereDate('date', $today)->first()
            ?? new ContentChannelMetric(['channel_id' => $channel->id, 'date' => $today]);
        $row->fill(['followers' => $followers, 'new_followers' => $previous === null ? null : $followers - $previous->followers])->save();
    }
}
