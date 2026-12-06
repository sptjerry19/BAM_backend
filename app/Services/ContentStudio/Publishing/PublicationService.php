<?php

namespace App\Services\ContentStudio\Publishing;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\Publishers\TikTok\TikTokAccount;
use App\Services\ContentStudio\Publishers\TikTok\TikTokApi;
use App\Services\ContentStudio\Publishers\TikTok\TikTokException;
use App\Services\ContentStudio\Quality\QualityGate;
use App\Services\ContentStudio\Render\RenderOutputs;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What a person can do about publishing: plan a post (with consent), cancel it,
 * record a post made by hand, and settle one whose result is unknown.
 */
final class PublicationService
{
    public function __construct(
        private readonly TikTokAccount $account,
        private readonly TikTokApi $api,
        private readonly PublishOptions $options,
        private readonly QualityGate $gate,
        private readonly RenderOutputs $renders,
        private readonly ItemPublishState $state,
        private readonly ContentEventLogger $events,
    ) {}

    /** Everything the publish screen must show before it may ask for consent. @return array<string, mixed> */
    public function preview(ContentItem $item): array
    {
        $health = $this->account->health();
        $creator = null;
        $creatorError = null;
        if ($health['ready']) {
            try {
                $creator = $this->api->creatorInfo($this->account->accessToken());
            } catch (TikTokException $e) {
                $creatorError = $e->getMessage();
            }
        }
        $report = $this->gate->evaluate($item);
        $video = $item->content_type === RenderOutputs::VIDEO;
        $producer = $this->renders->for($item);

        return [
            'health' => $health,
            'creator' => $creator,
            'creator_error' => $creatorError,
            'media_type' => $video ? 'video' : 'photo',
            'duration' => $video ? ($producer->readManifest($item, $producer->currentVersion($item))['video']['duration'] ?? null) : null,
            'defaults' => [
                'title' => Str::limit((string) $item->title, 89, '…'),
                'caption' => $this->gate->finalCaption($item),
                // synthetic narration is AI generated content and has to be labelled
                'ai_generated' => $video,
            ],
            'lock_version' => $item->lock_version,
            'render_version' => $producer->currentVersion($item),
            'findings' => $report->failed(),
            'publication' => $this->activePublication($item)?->only(['id', 'provider', 'status', 'scheduled_at', 'public_url']),
        ];
    }

    /**
     * Queue a post for TikTok. The call is the creator's consent to exactly these
     * options and this version of the content.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws PublishException
     */
    public function schedule(ContentItem $item, array $input, string $actor): ContentPublication
    {
        $this->assertPublishable($item, $input);
        $health = $this->account->health();
        if (! $health['ready']) {
            throw new PublishException('tiktok_not_ready', 'TikTok publishing is not ready: '.implode('; ', $health['problems']));
        }

        $accepted = array_values(array_map('strval', (array) ($input['accepted'] ?? [])));
        $report = $this->gate->evaluate($item);
        $blocking = array_values(array_filter($report->failed(), fn ($c) => $c['severity'] === 'block'));
        if ($blocking !== []) {
            throw new PublishException('quality_blocked', 'The quality gate blocks this item.', $blocking);
        }
        if (array_diff(array_column($report->failed(), 'code'), $accepted) !== []) {
            throw new PublishException('findings_changed', 'There are quality findings you have not seen. Reload and decide again.', $report->failed(), 409);
        }

        $tz = (string) config('content-studio.timezone');
        $at = empty($input['scheduled_at']) ? CarbonImmutable::now() : CarbonImmutable::parse((string) $input['scheduled_at'], $tz);
        if ($at->lessThan(now()->subMinutes(2)) || $at->greaterThan(now()->addDays((int) config('content-studio.publish.max_schedule_days')))) {
            throw new PublishException('bad_time', 'Choose a time from now to '.config('content-studio.publish.max_schedule_days').' days ahead.');
        }

        try {
            $creator = $this->api->creatorInfo($this->account->accessToken());
        } catch (TikTokException $e) {
            throw new PublishException('tiktok_'.$e->kind, 'TikTok will not accept a post right now: '.$e->getMessage());
        }

        $video = $item->content_type === RenderOutputs::VIDEO;
        $producer = $this->renders->for($item);
        $version = $producer->currentVersion($item);
        $duration = $video ? ($producer->readManifest($item, $version)['video']['duration'] ?? null) : null;
        $options = $this->options->validate($input, $creator, $video, $duration, $accepted)
            + ['render_version' => $version, 'accepted' => $accepted];

        return DB::transaction(function () use ($item, $input, $options, $at, $actor) {
            $locked = $this->lockFree($item, $input);
            $publication = ContentPublication::create([
                'content_item_id' => $locked->id,
                'channel_id' => $locked->channel_id,
                'provider' => TikTokAccount::PROVIDER,
                'status' => PublicationStatus::Pending,
                'idempotency_key' => hash('sha256', "{$locked->channel_id}|{$locked->id}|tiktok|{$at->utc()->toIso8601String()}|".Str::uuid()),
                'scheduled_at' => $at->utc(),
                'options_json' => $options,
                'consent_by' => $actor,
                'consent_at' => now(),
            ]);
            $locked->update(['scheduled_at' => $at->utc()]);
            $this->events->log('publication.scheduled', 'content_item', $locked->id, ['publication_id' => $publication->id, 'at' => $at->toIso8601String(), 'privacy' => $options['privacy_level']], $actor);

            return $publication;
        });
    }

    public function cancel(ContentPublication $publication, string $actor): void
    {
        $updated = ContentPublication::query()->whereKey($publication->id)->where('status', PublicationStatus::Pending->value)
            ->update(['status' => PublicationStatus::Cancelled->value, 'updated_at' => now()]);
        if ($updated === 0) {
            throw new PublishException('not_cancellable', 'Only a post that has not been sent yet can be cancelled here.');
        }
        $publication->item->update(['scheduled_at' => null]);
        $this->events->log('publication.cancelled', 'content_item', $publication->content_item_id, ['publication_id' => $publication->id], $actor);
    }

    /**
     * The package was uploaded by hand: record it so it is tracked and measured.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws PublishException
     */
    public function recordManual(ContentItem $item, array $input, string $actor): ContentPublication
    {
        $this->assertPublishable($item, $input);
        [$url, $postId] = $this->postAddress((string) ($input['url'] ?? ''));
        $at = empty($input['published_at']) ? CarbonImmutable::now() : CarbonImmutable::parse((string) $input['published_at'], (string) config('content-studio.timezone'));
        if ($at->greaterThan(now()->addMinutes(2))) {
            throw new PublishException('bad_time', 'The publication time cannot be in the future.');
        }

        return DB::transaction(function () use ($item, $input, $url, $postId, $at, $actor) {
            $locked = $this->lockFree($item, $input);
            $this->assertNewPost($postId);
            $publication = ContentPublication::create([
                'content_item_id' => $locked->id, 'channel_id' => $locked->channel_id, 'provider' => 'manual',
                'status' => PublicationStatus::Published, 'idempotency_key' => hash('sha256', "manual|{$locked->id}|{$url}"),
                'scheduled_at' => $at->utc(), 'sent_at' => $at->utc(), 'published_at' => $at->utc(),
                'provider_post_id' => $postId, 'public_url' => $url, 'consent_by' => $actor, 'consent_at' => now(),
            ]);
            $locked->update(['scheduled_at' => $at->utc()]);
            $this->state->walk($locked, [ContentStatus::Scheduling, ContentStatus::Scheduled, ContentStatus::Published], $actor);
            $this->events->log('publication.recorded_manual', 'content_item', $locked->id, ['publication_id' => $publication->id, 'url' => $url], $actor);

            return $publication;
        });
    }

    /**
     * Somebody looked at TikTok and knows what happened to an unknown publication.
     *
     * @throws PublishException
     */
    public function resolve(ContentPublication $publication, bool $posted, ?string $url, string $actor): ContentPublication
    {
        if ($publication->status !== PublicationStatus::Unknown) {
            throw new PublishException('not_unknown', 'Only a publication with an unknown result needs this.');
        }
        $address = $posted ? $this->postAddress((string) $url) : null;

        return DB::transaction(function () use ($publication, $posted, $address, $actor) {
            $item = $publication->item;
            if ($address !== null) {
                [$postUrl, $postId] = $address;
                $this->assertNewPost($postId, $publication->id);
                $publication->update(['status' => PublicationStatus::Published, 'published_at' => now(), 'public_url' => $postUrl, 'provider_post_id' => $postId, 'error_code' => null, 'error_message' => null]);
                $this->state->walk($item, [ContentStatus::Reconciliation, ContentStatus::Published], $actor);
            } else {
                $publication->update(['status' => PublicationStatus::Failed, 'error_code' => 'confirmed_not_posted']);
                $this->state->walk($item, [ContentStatus::Reconciliation, ContentStatus::Ready], $actor);
                $item->fresh()->update(['scheduled_at' => null]);
            }
            $this->events->log('publication.resolved', 'content_item', $item->id, ['publication_id' => $publication->id, 'posted' => $posted], $actor);

            return $publication->refresh();
        });
    }

    public function activePublication(ContentItem $item): ?ContentPublication
    {
        return ContentPublication::query()->where('content_item_id', $item->id)
            ->whereIn('status', array_map(fn ($s) => $s->value, PublicationStatus::active()))->latest('id')->first();
    }

    /** @param array<string, mixed> $input */
    private function assertPublishable(ContentItem $item, array $input): void
    {
        if ($item->brief_json['mock'] ?? false) {
            throw new PublishException('mock_content', 'A mock item cannot be published.');
        }
        if ($item->status !== ContentStatus::Ready) {
            throw new PublishException('not_ready', "Only a ready item can be published (item {$item->id} is {$item->status->value}).");
        }
        if ((int) ($input['lock_version'] ?? -1) !== $item->lock_version) {
            throw new PublishException('item_changed', 'The item changed in the meantime. Reload it and decide again.', status: 409);
        }
        if (isset($input['render_version']) && (int) $input['render_version'] !== $this->renders->for($item)->currentVersion($item)) {
            throw new PublishException('item_changed', 'The content was rendered again. Look at it before publishing.', status: 409);
        }
    }

    /** Inside a transaction: the item, locked, still ready and without a live publication. @param array<string, mixed> $input */
    private function lockFree(ContentItem $item, array $input): ContentItem
    {
        $locked = ContentItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
        $this->assertPublishable($locked, $input);
        if (($existing = $this->activePublication($locked)) !== null) {
            throw new PublishException('already_planned', "This item already has publication {$existing->id} ({$existing->status->value}).", status: 409);
        }

        return $locked;
    }

    /** @return array{0: string, 1: ?string} the post URL and its numeric id when the URL carries one */
    private function postAddress(string $url): array
    {
        $url = trim($url);
        if (preg_match('#^https://(?:www\.|vm\.|vt\.|m\.)?tiktok\.com/[^\s]+$#i', $url) !== 1 || mb_strlen($url) > 500) {
            throw new PublishException('bad_url', 'Give the https address of the post on tiktok.com.');
        }

        return [$url, preg_match('#/(?:video|photo)/(\d{6,30})#', $url, $m) === 1 ? $m[1] : null];
    }

    private function assertNewPost(?string $postId, ?int $except = null): void
    {
        if ($postId !== null && ContentPublication::query()->where('provider_post_id', $postId)->when($except, fn ($q) => $q->whereKeyNot($except))->exists()) {
            throw new PublishException('duplicate_post', 'That TikTok post is already recorded.', status: 409);
        }
    }
}
