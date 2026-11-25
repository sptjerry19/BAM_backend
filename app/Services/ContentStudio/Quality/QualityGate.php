<?php

namespace App\Services\ContentStudio\Quality;

use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Planning\TitleSimilarity;
use App\Services\ContentStudio\Render\RenderOutputs;
use App\Services\ContentStudio\Rights\RightsGate;
use Illuminate\Support\Facades\Storage;

/**
 * Last gate before an item counts as ready. It re-checks the FINAL text and the
 * stored files, not what the planner promised. `block` failures can only be fixed
 * by producing something different (no source, bad file, no rights); `review`
 * failures are for a human to read and decide.
 */
final class QualityGate
{
    public function __construct(
        private readonly TextRules $rules,
        private readonly TitleSimilarity $similarity,
        private readonly RenderOutputs $renders,
        private readonly RightsGate $rights,
    ) {}

    public function evaluate(ContentItem $item): QualityReport
    {
        $report = new QualityReport();
        $ed = (array) config('content-studio.editorial');

        $video = $item->content_type === RenderOutputs::VIDEO;
        $slides = (array) ($item->script_json['slides'] ?? []);
        // for a video, what the viewer hears and reads is its narration
        $spoken = array_map(fn ($line) => ['heading' => '', 'body' => (string) ($line['text'] ?? '')], (array) ($item->script_json['segments'] ?? []));
        $hashtags = (array) ($item->hashtags_json ?? []);
        $caption = $this->finalCaption($item, $ed);
        $text = $this->rules->viewerText((string) $item->title, (string) $item->hook, $caption, $video ? $spoken : $slides);

        // --- structure & text ---------------------------------------------------
        $report->add('format', $video || $item->content_type === 'carousel', 'block', 'only carousel and video posts are supported');
        $report->add('fields', trim((string) $item->title) !== '' && trim((string) $item->hook) !== '' && trim((string) $item->caption) !== '', 'review', 'title, hook and caption must not be empty');
        $report->add('hashtags', $this->hashtagsOk($hashtags, $ed), 'review', sprintf('need %d-%d valid, distinct hashtags', $ed['hashtags_min'], $ed['hashtags_max']));
        $report->add('caption_length', mb_strlen($caption) <= $ed['caption_max'], 'review', "caption with hashtags must be at most {$ed['caption_max']} characters");
        if ($video) {
            $report->add('script', $spoken !== [], 'block', 'the video has no narration script');
        } else {
            $report->add('slides', $this->slidesOk($slides, $ed), 'review', sprintf('%d-%d slides, heading <= %d and body <= %d characters', $ed['slides_min'], $ed['slides_max'], $ed['slide_heading_max'], $ed['slide_body_max']));
        }

        $forbidden = $this->rules->findPhrases($ed['forbidden_phrases'], $text);
        $report->add('claims', $forbidden === [], 'review', 'unsupported claim: '.implode(', ', $forbidden));
        if ($item->slot->value !== 'news') {
            $newsOnly = $this->rules->findPhrases($ed['news_only_phrases'], $text);
            $report->add('news_phrases', $newsOnly === [], 'review', 'news-only wording outside a news post: '.implode(', ', $newsOnly));
        }
        // --- sources & rights ------------------------------------------------------
        $this->checkSources($item, $report, $caption);

        // --- equipment: no invented specs or prices ---------------------------------------
        if ($item->slot->value === 'equipment') {
            $this->checkEquipment($item, $report, $text);
        }

        // --- files ---------------------------------------------------------------------
        $video ? $this->checkVideo($item, $report) : $this->checkAssets($item, $report, count($slides));

        // --- repeats -------------------------------------------------------------------
        $similar = $this->mostSimilarRecent($item, (int) $ed['duplicate_window_days']);
        $report->add('duplicate', $similar < (float) $ed['duplicate_similarity'], 'review', sprintf('title is %.0f%% similar to a recent post', $similar * 100));

        // --- planner doubts / mock output ----------------------------------------------------
        $reason = trim((string) ($item->brief_json['review_reason'] ?? ''));
        $report->add('review_flag', $reason === '', 'review', $reason);

        return $report;
    }

    /**
     * The exact caption that would be posted. A required disclosure is appended HERE, by construction,
     * so it can never be forgotten (and it counts towards the length limit). That is why there is no
     * separate "disclosure present" check: it would only test its own output.
     */
    public function finalCaption(ContentItem $item, ?array $ed = null): string
    {
        $ed ??= (array) config('content-studio.editorial');
        $text = trim((string) $item->caption)."\n\n".implode(' ', (array) ($item->hashtags_json ?? []));
        if ($ed['disclosure_required']) {
            $text .= ' '.$ed['disclosure_text'];
        }

        return trim($text);
    }

    /** @param list<string> $hashtags @param array<string, mixed> $ed */
    private function hashtagsOk(array $hashtags, array $ed): bool
    {
        $count = count($hashtags);
        if ($count < $ed['hashtags_min'] || $count > $ed['hashtags_max'] || $count !== count(array_unique(array_map('mb_strtolower', $hashtags)))) {
            return false;
        }
        foreach ($hashtags as $tag) {
            if (! $this->rules->validHashtag((string) $tag, (int) $ed['hashtag_max_length'])) {
                return false;
            }
        }

        return true;
    }

    /** @param list<array<string, string>> $slides @param array<string, mixed> $ed */
    private function slidesOk(array $slides, array $ed): bool
    {
        if (count($slides) < $ed['slides_min'] || count($slides) > $ed['slides_max']) {
            return false;
        }
        foreach ($slides as $slide) {
            $heading = trim((string) ($slide['heading'] ?? ''));
            $body = trim((string) ($slide['body'] ?? ''));
            if ($heading === '' || $body === '' || mb_strlen($heading) > $ed['slide_heading_max'] || mb_strlen($body) > $ed['slide_body_max']) {
                return false;
            }
        }

        return true;
    }

    private function checkSources(ContentItem $item, QualityReport $report, string $caption): void
    {
        $sources = $item->sources()->get();

        if ($item->slot->value === 'news') {
            $okSources = $sources->filter(fn (ContentSource $s) => $s->bucket === 'news' && $s->trust === 'official' && $s->published_at !== null);
            $report->add('news_source', $okSources->isNotEmpty(), 'block', 'a news post needs at least one official, dated news source');

            $named = $okSources->contains(fn (ContentSource $s) => $s->creator && str_contains(mb_strtolower($caption), mb_strtolower($s->creator)));
            $report->add('news_credit', $named && str_contains(mb_strtolower($caption), 'nguồn:'), 'review', 'caption must credit the source ("Nguồn: <publisher>")');
        }

        // A source used as an ASSET (not just as a fact) must be cleared for publishing.
        // judged now, so an expired or withdrawn permission is caught even after the render
        $assetSources = $sources->filter(fn (ContentSource $s) => $s->pivot->usage === 'asset');
        $problems = [];
        foreach ($assetSources as $source) {
            foreach ($this->rights->problems($source) as $problem) {
                $problems[] = "source {$source->id}: {$problem}";
            }
        }
        $report->add('source_rights', $problems === [], 'block', 'media without publishing rights: '.implode('; ', $problems));
        if ($item->content_type === RenderOutputs::VIDEO) {
            $report->add('video_source', $assetSources->isNotEmpty(), 'block', 'a video needs the source its footage comes from');
        }
    }

    private function checkEquipment(ContentItem $item, QualityReport $report, string $text): void
    {
        $snapshots = $item->products()->get();
        $allowed = [];
        $priceOk = false;
        $maxAge = now()->subDays((int) config('content-studio.equipment.price_max_age_days'));

        foreach ($snapshots as $snap) {
            $allowed = array_merge($allowed, $this->rules->specTokens(implode(' ', (array) ($snap->facts_snapshot_json['facts'] ?? []))));
            $price = (array) ($snap->price_snapshot_json ?? []);
            // freshness is judged now, not when the plan was made
            $priceOk = $priceOk || (($price['visible'] ?? false) && ! empty($price['synced_at']) && now()->parse($price['synced_at'])->greaterThanOrEqualTo($maxAge));
        }

        $invented = array_values(array_diff($this->rules->specTokens($text), $allowed));
        $report->add('equipment_specs', $invented === [], 'review', 'measurements that are not in the product data: '.implode(', ', $invented));
        $report->add('equipment_price', $priceOk || ! $this->rules->hasCurrency($text), 'review', 'a price is mentioned but no fresh price is on record');
    }

    private function checkAssets(ContentItem $item, QualityReport $report, int $slideCount): void
    {
        $producer = $this->renders->for($item);
        $version = $producer->currentVersion($item);
        $manifest = $producer->readManifest($item, $version);
        $report->add('render', $manifest !== null, 'block', "no complete render for version {$version}");
        if ($manifest === null) {
            return;
        }

        $storage = Storage::disk($producer->disk());
        $problems = [];
        if (count($manifest['slides']) !== $slideCount) {
            $problems[] = sprintf('%d images for %d slides', count($manifest['slides']), $slideCount);
        }
        foreach ($manifest['slides'] as $slide) {
            $bytes = $storage->get($slide['path']);
            if ($bytes === null || $bytes === '') {
                $problems[] = "slide {$slide['index']} is empty";

                continue;
            }
            if (hash('sha256', $bytes) !== $slide['sha256']) {
                $problems[] = "slide {$slide['index']} checksum differs from the manifest";
            }
            $size = @getimagesizefromstring($bytes);
            if ($size === false || $size[2] !== IMAGETYPE_PNG || $size[0] !== (int) config('content-studio.render.width') || $size[1] !== (int) config('content-studio.render.height')) {
                $problems[] = "slide {$slide['index']} is not a ".config('content-studio.render.width').'x'.config('content-studio.render.height').' PNG';
            }
        }
        $report->add('assets', $problems === [], 'block', implode('; ', $problems));

        $unlicensed = $item->assets()->where('kind', 'carousel_slide')->where(fn ($q) => $q->whereNull('license_state')->orWhere('license_state', '!=', 'original'))->count();
        $report->add('asset_rights', $unlicensed === 0, 'block', "{$unlicensed} slide image(s) without a clear licence");
    }

    /** The stored file is the one that was probed, in the format TikTok expects, and the voice fits the play. */
    private function checkVideo(ContentItem $item, QualityReport $report): void
    {
        $producer = $this->renders->for($item);
        $version = $producer->currentVersion($item);
        $manifest = $producer->readManifest($item, $version);
        $report->add('render', $manifest !== null, 'block', "no complete render for version {$version}");
        if ($manifest === null) {
            return;
        }
        $video = $manifest['video'];
        $cfg = (array) config('content-studio.video');

        $report->add('assets', $this->sha256($producer->disk(), $video['path']) === $video['sha256'], 'block', 'the video file differs from the manifest');

        $wrong = [];
        if ((int) $video['width'] !== (int) $cfg['width'] || (int) $video['height'] !== (int) $cfg['height']) {
            $wrong[] = "size {$video['width']}x{$video['height']}";
        }
        if (($video['video_codec'] ?? '') !== 'h264' || ($video['pix_fmt'] ?? '') !== 'yuv420p') {
            $wrong[] = 'video is not H.264 yuv420p';
        }
        if (abs((float) ($video['fps'] ?? 0) - (float) $cfg['fps']) > 0.5) {
            $wrong[] = "{$video['fps']} fps";
        }
        if (($video['audio_codec'] ?? null) !== 'aac') {
            $wrong[] = 'audio is not AAC';
        }
        if ((float) $video['duration'] > (float) $cfg['max_clip_seconds'] + 1) {
            $wrong[] = "too long ({$video['duration']}s)";
        }
        $report->add('video_format', $wrong === [], 'block', implode('; ', $wrong));

        $audio = $item->sources()->wherePivot('usage', 'asset')->get()
            ->map(fn (ContentSource $s) => $this->rights->audioProblem($s, $manifest))->filter()->implode('; ');
        $report->add('original_audio', $audio === '', 'block', $audio);

        $late = array_map(fn ($i) => $i + 1, (array) ($manifest['late_lines'] ?? []));
        $report->add('voice_timing', $late === [], 'review', 'the voice runs late on line(s) '.implode(', ', $late).': shorten the text');
        $cut = array_map(fn ($i) => $i + 1, (array) ($manifest['cut_lines'] ?? []));
        $report->add('voice_cut', $cut === [], 'review', 'the voice is cut off at the end on line(s) '.implode(', ', $cut));
        $report->add('transcript_confidence', empty($item->brief_json['transcript_low_confidence']), 'review', 'the speech was hard to recognise: check the translation against the original');
    }

    private function sha256(string $disk, string $path): ?string
    {
        $stream = Storage::disk($disk)->readStream($path);
        if (! is_resource($stream)) {
            return null;
        }
        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }

    private function mostSimilarRecent(ContentItem $item, int $days): float
    {
        $titles = ContentItem::query()
            ->where('channel_id', $item->channel_id)
            ->where('id', '!=', $item->id)
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', now()->subDays($days))
            ->whereNotNull('title')
            ->limit(200)
            ->pluck('title');

        return $this->similarity->mostSimilar((string) $item->title, $titles);
    }
}
