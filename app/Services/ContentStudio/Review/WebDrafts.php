<?php

namespace App\Services\ContentStudio\Review;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Enums\ContentStudio\RunStatus;
use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentSource;
use App\Models\Product;
use App\Services\ContentStudio\Ops\AutomationGate;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\Ops\DraftSettings;
use App\Services\ContentStudio\Pipeline\ContentPipelineStarter;
use App\Services\ContentStudio\Render\RenderOutputs;
use App\Services\ContentStudio\Sources\EquipmentProvider;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\Video\SourceLibrary;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\VideoItemFactory;
use App\Services\ContentStudio\Video\VideoProducer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class WebDrafts
{
    public function __construct(
        private readonly AutomationGate $automation,
        private readonly DraftSettings $settings,
        private readonly ContentPipelineStarter $pipeline,
        private readonly ContentStateMachine $states,
        private readonly ContentEventLogger $events,
    ) {}

    public function create(array $data, string $actor): array
    {
        $channel = ContentChannel::default();
        $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($channel, $data, $actor, $hash) {
            ContentChannel::whereKey($channel->id)->lockForUpdate()->firstOrFail();
            $existing = ContentItem::where('channel_id', $channel->id)->where('web_request_id', $data['request_id'])->first();
            if ($existing) {
                if (! hash_equals($existing->web_request_hash, $hash)) {
                    throw new HttpException(409, __('messages.content_studio.request_conflict'));
                }
                return ['id' => $existing->id, 'run_id' => $existing->runs()->oldest()->value('id'), 'replayed' => true];
            }

            $this->requireAvailable();
            $defaults = $this->settings->get($channel);
            $isVideo = $data['content_type'] === RenderOutputs::VIDEO;
            $proposed = isset($data['proposed_publish_at']) ? CarbonImmutable::parse($data['proposed_publish_at']) : null;
            $day = ($proposed ?? CarbonImmutable::now())->setTimezone($channel->timezone);
            $item = $isVideo
                ? app(VideoItemFactory::class)->create(
                    ContentSource::findOrFail($data['source_ids'][0]),
                    $day,
                    (float) ($data['clip_start'] ?? 0),
                    isset($data['clip_end']) ? (float) $data['clip_end'] : null,
                    mock: (bool) ($data['mock'] ?? false),
                )
                : ContentItem::create([
                    'channel_id' => $channel->id,
                    'slot' => $data['slot'] ?? $defaults['slot'],
                    'content_type' => 'carousel',
                    'title' => $data['title'],
                    'hook' => $data['hook'] ?? null,
                    'caption' => $data['caption'],
                    'hashtags_json' => $data['hashtags'] ?? [],
                    'script_json' => ['slides' => array_values($data['slides'])],
                ]);

            if (! $isVideo) {
                $item->sources()->attach($data['source_ids'] ?? [], ['usage' => 'reference']);
            }
            foreach (Product::whereKey($data['product_ids'] ?? [])->get() as $product) {
                $facts = app(EquipmentProvider::class)->factsFor($product);
                $item->products()->create([
                    'product_id' => $product->id, 'role' => 'subject',
                    'facts_snapshot_json' => array_intersect_key($facts, array_flip(['name', 'brand', 'facts', 'source_url', 'spec_source_url'])),
                    'price_snapshot_json' => $facts['price'],
                ]);
            }

            $item->forceFill([
                'web_request_id' => $data['request_id'],
                'web_request_hash' => $hash,
                'brief_json' => array_replace($item->brief_json ?? [], [
                    'plan_date' => $day->toDateString(),
                    'editorial_brief' => $data['brief'],
                    'language' => $isVideo ? 'vi' : ($data['language'] ?? $defaults['language']),
                    'proposed_publish_at' => $proposed?->utc()->toIso8601String(),
                    'render_version' => 1,
                    'mock' => (bool) ($data['mock'] ?? false),
                    'web_review_required' => true,
                ]),
            ])->save();
            $run = $this->pipeline->start($item);
            $this->events->log('content.web_created', 'content_item', $item->id, ['run_id' => $run->id], $actor);

            return ['id' => $item->id, 'run_id' => $run->id, 'replayed' => false];
        });
    }

    public function editable(ContentItem $item): bool
    {
        return in_array($item->status, [ContentStatus::Idea, ContentStatus::NeedsReview, ContentStatus::Ready, ContentStatus::Blocked, ContentStatus::Failed], true)
            && ($item->content_type !== RenderOutputs::VIDEO || ! empty($item->script_json['segments']))
            && ! $item->runs()->whereIn('status', [RunStatus::Pending, RunStatus::Running])->exists()
            && ! $item->publications()->whereIn('status', PublicationStatus::active())->exists();
    }

    public function edit(ContentItem $item, array $data, string $actor): array
    {
        $this->requireAvailable();
        return DB::transaction(function () use ($item, $data, $actor) {
            $item = ContentItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($item->lock_version !== (int) $data['lock_version'] || ! $this->editable($item)) {
                throw new HttpException(409, __('messages.content_studio.draft_conflict'));
            }
            $isVideo = $item->content_type === RenderOutputs::VIDEO;
            $script = $item->script_json ?? [];
            if ($isVideo) {
                $script['segments'] = $this->segments($item, array_values($data['segments']));
            } else {
                $script['slides'] = array_values($data['slides']);
            }
            $version = app(RenderOutputs::class)->for($item)->currentVersion($item) + 1;
            $item->fill([
                'title' => $data['title'], 'hook' => $data['hook'] ?? null, 'caption' => $data['caption'],
                'script_json' => $script,
                'hashtags_json' => $data['hashtags'] ?? $item->hashtags_json,
                'brief_json' => array_replace($item->brief_json ?? [], ['render_version' => $version, 'web_review_required' => true]),
            ])->save();
            if (in_array($item->status, [ContentStatus::Ready, ContentStatus::Blocked], true)) {
                $item = $this->states->transition($item, ContentStatus::NeedsReview, 'Edited draft requires review.', $actor);
            }
            if ($item->status !== ContentStatus::Idea) {
                $item = $this->states->transition($item, ContentStatus::Producing, actor: $actor);
            } else {
                $item = $this->states->advanceTo($item, ContentStatus::Producing, $actor);
            }
            $run = $this->pipeline->start($item, renderVideoOnly: $isVideo);
            $this->events->log('content.web_edited', 'content_item', $item->id, ['run_id' => $run->id, 'render_version' => $version], $actor);

            return ['id' => $item->id, 'run_id' => $run->id, 'render_version' => $version];
        });
    }

    private function requireAvailable(): void
    {
        if (! config('content-studio.enabled') || $this->automation->isPaused()) {
            throw new HttpException(409, __('messages.content_studio.draft_paused'));
        }
    }

    private function segments(ContentItem $item, array $segments): array
    {
        $producer = app(VideoProducer::class);
        $source = $producer->sourceOf($item);
        $asset = $source ? app(SourceLibrary::class)->asset($source) : null;
        if ($asset === null) {
            throw new VideoException('source_missing', __('messages.content_studio.source_missing'));
        }

        $length = $producer->clip($item, $asset)['length'];
        $previous = 0.0;
        foreach ($segments as &$segment) {
            $segment['start'] = (float) $segment['start'];
            $segment['end'] = (float) $segment['end'];
            if ($segment['start'] < $previous || $segment['end'] > $length) {
                throw new VideoException('commentary_invalid', __('messages.content_studio.commentary_invalid'));
            }
            $previous = $segment['end'];
        }
        return $segments;
    }
}
