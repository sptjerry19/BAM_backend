<?php

namespace App\Services\ContentStudio\Analytics;

use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentChannelMetric;
use App\Models\ContentStudio\ContentPublication;
use Illuminate\Support\Collection;

/**
 * Compares posts of the last N days by slot and format, using each post's latest
 * numbers. It reports sample sizes and says when a group is too small to mean anything.
 */
final class Scorecard
{
    /** @return array<string, mixed> */
    public function build(int $days): array
    {
        $publications = ContentPublication::query()->where('status', PublicationStatus::Published->value)
            ->where('published_at', '>=', now()->subDays($days))
            ->with(['item:id,slot,content_type,title', 'snapshots' => fn ($q) => $q->orderBy('captured_at')->orderBy('id')])
            ->orderByDesc('published_at')->get();

        $posts = $publications->map(function (ContentPublication $p) {
            $latest = $p->snapshots->last();

            return [
                'publication_id' => $p->id,
                'item_id' => $p->content_item_id,
                'title' => $p->item->title,
                'slot' => $p->item->slot->value,
                'format' => $p->item->content_type,
                'provider' => $p->provider,
                'published_at' => $p->published_at?->toIso8601String(),
                'public_url' => $p->public_url,
                'captured_at' => $latest?->captured_at->toIso8601String(),
                'views' => $latest?->views,
                'likes' => $latest?->likes,
                'comments' => $latest?->comments,
                'shares' => $latest?->shares,
                'avg_watch_seconds' => $latest?->avg_watch_seconds,
                'completion_rate' => $latest?->completion_rate,
            ];
        });

        $followers = ContentChannelMetric::query()->where('channel_id', ContentChannel::default()->id)
            ->whereDate('date', '>=', now()->subDays($days)->toDateString())->orderBy('date')->get();

        return [
            'days' => $days,
            'totals' => $this->summary($posts),
            'by_slot' => $posts->groupBy('slot')->map(fn ($group) => $this->summary($group))->all(),
            'by_format' => $posts->groupBy('format')->map(fn ($group) => $this->summary($group))->all(),
            'followers' => $followers->map(fn ($m) => ['date' => $m->date->toDateString(), 'followers' => $m->followers, 'new_followers' => $m->new_followers])->values()->all(),
            'posts' => $posts->values()->all(),
        ];
    }

    /** @param Collection<int, array<string, mixed>> $posts @return array<string, mixed> */
    private function summary(Collection $posts): array
    {
        $withViews = $posts->filter(fn ($p) => $p['views'] !== null);
        // engagement only where all parts are known, otherwise it would look lower than it is
        $complete = $withViews->filter(fn ($p) => $p['views'] > 0 && $p['likes'] !== null && $p['comments'] !== null && $p['shares'] !== null);
        $views = $complete->sum('views');

        return [
            'posts' => $posts->count(),
            'measured' => $withViews->count(),
            'avg_views' => $withViews->isEmpty() ? null : (int) round($withViews->avg('views')),
            'engagement_rate' => $views > 0 ? round($complete->sum(fn ($p) => $p['likes'] + $p['comments'] + $p['shares']) / $views * 100, 2) : null,
            'enough_data' => $withViews->count() >= (int) config('content-studio.analytics.min_sample'),
        ];
    }
}
