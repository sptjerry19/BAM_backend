<?php

namespace App\Services\ContentStudio\Video;

use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPlan;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\Rights\RightsGate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Plans a video post cut from a source we may use. It fills the tutorial slot of a day. */
final class VideoItemFactory
{
    public const SLOT = 'tutorial';

    public function __construct(
        private readonly SourceLibrary $library,
        private readonly RightsGate $rights,
        private readonly VideoProducer $producer,
        private readonly ContentEventLogger $events,
    ) {}

    /**
     * @param  list<array{start: float, end: float, text: string}>  $commentary  our own narration; empty = translate the speech
     *
     * @throws VideoException
     */
    public function create(ContentSource $source, CarbonImmutable $date, float $start = 0, ?float $end = null, array $commentary = [], bool $mock = false): ContentItem
    {
        $problems = $this->rights->problems($source);
        if ($problems !== []) {
            throw new VideoException('blocked_rights', "Source {$source->id} may not be used: ".implode('; ', $problems));
        }
        $asset = $this->library->asset($source)
            ?? throw new VideoException('source_missing', "Source {$source->id} has no stored file (content:ingest-video).");

        $brief = [
            'plan_date' => $date->toDateString(),
            'render_version' => 1,
            'clip' => ['start' => $start, 'end' => $end],
            'commentary' => $this->validCommentary($commentary),
            'source_id' => $source->id,
            'mock' => $mock,
            'review_reason' => null,
            'viewer_question' => null,
            'demand_basis' => 'hypothesis',
            'proposed_publish_at' => CarbonImmutable::parse($date->toDateString().' '.config('content-studio.slots.'.self::SLOT.'.publish_at'), (string) config('content-studio.timezone'))->utc()->toIso8601String(),
        ];
        $clip = $this->producer->clip(new ContentItem(['brief_json' => $brief]), $asset);
        foreach ($brief['commentary'] as $line) {
            if ($line['end'] > $clip['length']) {
                throw new VideoException('commentary_invalid', 'A commentary line ends after the clip (times are counted from the start of the clip).');
            }
        }

        return DB::transaction(function () use ($source, $date, $brief, $start, $end) {
            $channel = ContentChannel::default();
            $plan = ContentPlan::query()->where('channel_id', $channel->id)->whereDate('plan_date', $date->toDateString())->first()
                ?? ContentPlan::create(['channel_id' => $channel->id, 'plan_date' => $date->toDateString(), 'status' => 'planned']);
            ContentPlan::query()->whereKey($plan->id)->lockForUpdate()->first();

            $taken = $plan->items()->get()->first(fn (ContentItem $i) => $i->slot->value === self::SLOT && ! in_array($i->status->value, ['cancelled', 'failed', 'blocked'], true));
            if ($taken !== null) {
                throw new VideoException('slot_taken', 'The '.self::SLOT." slot of {$date->toDateString()} already has item {$taken->id}. Cancel it or pick another date.");
            }

            $fingerprint = hash('sha256', "video|{$source->id}|{$start}|".($end ?? 'end'));
            $same = ContentItem::query()->where('channel_id', $channel->id)->where('fingerprint', $fingerprint)->first();
            if ($same !== null) {
                // a blocked or cancelled item can never be produced: it gives the clip back
                if (! in_array($same->status->value, ['cancelled', 'blocked'], true)) {
                    throw new VideoException('duplicate', "This clip already has item {$same->id} ({$same->status->value}). Retry it, or cancel it first.");
                }
                $same->forceFill(['fingerprint' => null])->save();
            }

            $item = ContentItem::create([
                'plan_id' => $plan->id, 'channel_id' => $channel->id, 'slot' => self::SLOT, 'content_type' => 'video',
                'title' => "Video từ nguồn #{$source->id}", 'brief_json' => $brief, 'fingerprint' => $fingerprint,
            ]);
            $item->sources()->attach($source->id, ['usage' => 'asset']);
            $this->events->log('content.video_created', 'content_item', $item->id, ['source_id' => $source->id, 'date' => $date->toDateString()]);

            return $item;
        });
    }

    /** @param array<array-key, mixed> $lines @return list<array{start: float, end: float, text: string}> */
    private function validCommentary(array $lines): array
    {
        $limits = (array) config('content-studio.video.script_limits');
        $out = [];
        $previous = 0.0;
        foreach (array_values($lines) as $i => $line) {
            $start = is_array($line) && is_numeric($line['start'] ?? null) ? (float) $line['start'] : null;
            $end = is_array($line) && is_numeric($line['end'] ?? null) ? (float) $line['end'] : null;
            $text = is_array($line) ? trim((string) ($line['text'] ?? '')) : '';
            if ($start === null || $end === null || $start < $previous || $end <= $start || $text === '' || mb_strlen($text) > $limits['segment_chars_max']) {
                throw new VideoException('commentary_invalid', 'Commentary line '.($i + 1).' needs start < end (in order, not overlapping) and a text of at most '.$limits['segment_chars_max'].' characters.');
            }
            $out[] = ['start' => $start, 'end' => $end, 'text' => $text];
            $previous = $end;
        }
        if (count($out) > $limits['segments_max']) {
            throw new VideoException('commentary_invalid', 'Too many commentary lines.');
        }

        return $out;
    }
}
