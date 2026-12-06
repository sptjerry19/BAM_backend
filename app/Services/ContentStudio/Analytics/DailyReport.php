<?php

namespace App\Services\ContentStudio\Analytics;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentAiRun;
use App\Models\ContentStudio\ContentAsset;
use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPlan;
use App\Models\ContentStudio\ContentPublication;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Publishers\ManualExportPublisher;
use App\Services\ContentStudio\Quality\QualityGate;
use App\Services\ContentStudio\Render\RenderOutputs;
use App\Services\ContentStudio\Rights\RightsGate;
use App\Services\ContentStudio\Video\SourceLibrary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * report.json and report.md of one plan date, in the shape of the skill's contract
 * (storage-and-report.md). Only what really exists is listed: counts come from files,
 * unknown values are null with a reason, nothing is "scheduled" without a publication.
 */
final class DailyReport
{
    public function __construct(
        private readonly RenderOutputs $renders,
        private readonly ManualExportPublisher $exporter,
        private readonly QualityGate $gate,
        private readonly SourceLibrary $library,
        private readonly RightsGate $rights,
        private readonly Scorecard $scorecard,
    ) {}

    /** @return array{directory: string, report: array<string, mixed>} */
    public function write(CarbonImmutable $date): array
    {
        $report = $this->build($date);
        $directory = config('content-studio.storage.prefix').'/reports/'.$date->toDateString();
        $disk = Storage::disk((string) config('content-studio.storage.disk'));
        $disk->put("{$directory}/report.json", json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $disk->put("{$directory}/report.md", $this->markdown($report));

        return ['directory' => $directory, 'report' => $report];
    }

    /** @return array<string, mixed> */
    public function build(CarbonImmutable $date): array
    {
        $tz = (string) config('content-studio.timezone');
        $day = CarbonImmutable::parse($date->toDateString(), $tz)->startOfDay();
        $between = [$day->utc(), $day->endOfDay()->utc()];
        $channel = ContentChannel::default();
        $plan = ContentPlan::query()->where('channel_id', $channel->id)->whereDate('plan_date', $day->toDateString())->first();

        $items = $plan === null ? collect() : ContentItem::query()->where('plan_id', $plan->id)->where('status', '!=', 'cancelled')->orderBy('id')->get();
        $own = $items->map(fn (ContentItem $i) => $this->item($i))->values();

        $downloads = ContentSource::query()->where('bucket', SourceLibrary::BUCKET)->whereBetween('downloaded_at', $between)->orderBy('id')->get()
            ->map(fn (ContentSource $s) => $this->source($s))->values();
        $blocked = ContentSource::query()->where('bucket', SourceLibrary::BUCKET)->whereIn('download_status', ['download_blocked', 'download_failed'])
            ->whereBetween('updated_at', $between)->orderBy('id')->get()->map(fn (ContentSource $s) => $this->source($s))->values();

        $target = ['originals' => (int) config('content-studio.report.target_originals'), 'downloaded_videos' => (int) config('content-studio.report.target_downloads')];
        // only content with a finished file counts; a download counts only while its file exists
        $actual = ['originals' => $own->filter(fn ($i) => $i['src']['media_paths'] !== [])->count(), 'downloaded_videos' => $downloads->filter(fn ($i) => $i['src']['media_paths'] !== [])->count()];
        $missing = ['originals' => max(0, $target['originals'] - $actual['originals']), 'downloaded_videos' => max(0, $target['downloaded_videos'] - $actual['downloaded_videos'])];

        $ai = ContentAiRun::query()->whereBetween('created_at', $between)->where('status', 'ok')->get();

        return [
            'campaign_id' => 'content-studio-'.$day->toDateString(),
            'generated_at' => now($tz)->toIso8601String(),
            'timezone' => $tz,
            'research_path' => null,
            'delivery' => [
                'target' => $target, 'actual' => $actual, 'missing' => $missing,
                'status' => array_sum($missing) === 0 ? 'complete' : 'incomplete',
                'download_attempts' => $downloads->concat($blocked)->map(fn ($i) => [
                    'url' => $i['src']['source_urls'][0], 'result' => $i['schedule_status'], 'file' => $i['src']['media_paths'][0] ?? null,
                ])->values()->all(),
            ],
            'items' => $own->concat($downloads)->concat($blocked)->values()->all(),
            'shortfalls' => $plan?->shortfalls_json ?? [],
            'blockers' => $items->filter(fn ($i) => in_array($i->status, [ContentStatus::Blocked, ContentStatus::Failed, ContentStatus::NeedsReview, ContentStatus::PublishUnknown], true))
                ->map(fn ($i) => ['item_id' => $i->id, 'status' => $i->status->value, 'reason' => $i->blocked_reason])->values()->all(),
            'backlog' => ['needs_review' => ContentItem::where('status', 'needs_review')->count(), 'ready_unpublished' => ContentItem::where('status', 'ready')->count()],
            'ai' => [
                'calls' => $ai->count(), 'tokens_in' => (int) $ai->sum('tokens_in'), 'tokens_out' => (int) $ai->sum('tokens_out'),
                // 0 with unknown prices would look free
                'estimated_cost_usd' => config('content-studio.ai.pricing.input_per_mtok') === null ? null : round((float) $ai->sum('estimated_cost_usd'), 4),
            ],
            'publications' => ContentPublication::query()->whereBetween('updated_at', $between)->orderBy('id')->get()
                ->map(fn ($p) => $p->only(['id', 'content_item_id', 'provider', 'status', 'scheduled_at', 'published_at', 'public_url', 'error_code']))->all(),
            'scorecard' => ['last_7_days' => $this->scorecard->build(7), 'last_28_days' => $this->scorecard->build(28)],
        ];
    }

    /** @return array<string, mixed> */
    private function item(ContentItem $item): array
    {
        $producer = $this->renders->for($item);
        $manifest = $producer->readManifest($item, $producer->currentVersion($item));
        $video = $item->content_type === RenderOutputs::VIDEO;
        $media = $manifest === null ? [] : ($video ? [$manifest['video']['path']] : array_column($manifest['slides'], 'path'));
        $publication = ContentPublication::query()->where('content_item_id', $item->id)->latest('id')->first();
        $sources = $item->sources()->get();
        $footage = $video ? $sources->first(fn ($s) => $s->pivot->usage === 'asset') : null;

        [$publishAt, $scheduleStatus, $why] = match (true) {
            $publication?->status === PublicationStatus::Published => [$publication->published_at, 'published', null],
            in_array($publication?->status, [PublicationStatus::Processing, PublicationStatus::Sending], true) => [$publication->scheduled_at, 'scheduled', null],
            $publication?->status === PublicationStatus::Pending => [$publication->scheduled_at, 'proposed', 'queued here; TikTok has not accepted it yet'],
            $item->status === ContentStatus::Ready => [null, 'awaiting_review', 'ready, but nobody has planned the post'],
            $item->status === ContentStatus::NeedsReview => [null, 'awaiting_review', 'waiting for review'],
            in_array($item->status, [ContentStatus::Blocked, ContentStatus::Failed], true) => [null, 'production_blocked', $item->blocked_reason],
            default => [null, $publication?->status?->value ?? 'awaiting_review', 'not finished'],
        };

        return [
            'id' => 'content-item-'.$item->id,
            'bucket' => 'schedule',
            'media_type' => $video ? 'video' : 'carousel',
            'publish_at' => $publishAt?->setTimezone((string) config('content-studio.timezone'))->toIso8601String(),
            'publish_time_reason' => $why,
            'content' => ['title' => $item->title, 'hook' => $item->hook, 'summary' => $item->brief_json['viewer_question'] ?? null, 'caption' => $this->gate->finalCaption($item)],
            'src' => ['media_paths' => $media, 'source_urls' => $sources->pluck('canonical_url')->all(), 'related_source_ids' => $sources->pluck('id')->all()],
            'trend_classification' => $item->brief_json['demand_basis'] ?? 'hypothesis',
            'trend_evidence' => null,
            'rights_status' => $footage?->rights_status->value ?? 'owned',
            'qa_status' => $item->status->value,
            'schedule_status' => $scheduleStatus,
            'notes' => ContentAsset::query()->where('content_item_id', $item->id)->where('kind', 'export_package')->exists() ? 'export package: '.$this->exporter->directory($item) : null,
            'audio' => [
                'current_asset_audio' => $video ? 'voice' : 'none', 'listening_status' => $video ? 'not_done' : 'not_applicable',
                'research_status' => 'not_done', 'candidates' => [], 'selected_track' => null, 'selection_reason' => 'no music research in this system',
                'voiceover_plan' => $video ? ($manifest['voice'] ?? null) : null, 'mix_plan' => null, 'attachment_method' => null,
                'implementation_status' => $video ? 'embedded_in_file' : 'not_selected', 'remaining_steps' => [],
            ],
            'caption_strategy' => ['chosen_opening' => $item->hook, 'alternatives' => [], 'keywords' => [], 'reason' => null, 'cta' => null, 'status' => 'proposed'],
            'hashtags' => array_map(fn ($tag) => ['tag' => $tag, 'reason' => null, 'evidence_status' => 'topic_relevance_only'], (array) $item->hashtags_json),
            'platform_post_id' => $publication?->provider_post_id,
            'platform_post_uuid' => null,
            'planner_url' => $publication?->public_url,
        ];
    }

    /** @return array<string, mixed> */
    private function source(ContentSource $source): array
    {
        $asset = $this->library->asset($source);
        $exists = $asset !== null && Storage::disk($asset->storage_disk)->exists($asset->path);
        $publishable = $this->rights->problems($source) === [];

        return [
            'id' => 'source-'.$source->id,
            'bucket' => 'reup',
            'media_type' => 'video',
            'publish_at' => null,
            'publish_time_reason' => $publishable ? 'a source is not a post' : 'no publishing rights recorded',
            'content' => ['title' => $source->title, 'hook' => null, 'summary' => null, 'caption' => $source->proposed_caption,
                'caption_status' => $source->proposed_caption === null ? 'not_written' : 'proposed', 'original_caption' => $source->original_caption],
            'src' => ['media_paths' => $exists ? [$asset->path] : [], 'source_urls' => [$source->canonical_url], 'related_source_ids' => [$source->id]],
            'trend_classification' => 'hypothesis',
            'trend_evidence' => $source->trend_evidence_json,
            'rights_status' => $source->rights_status->value,
            'qa_status' => null,
            'schedule_status' => $exists ? ($publishable ? 'awaiting_review' : 'reference_only') : ($source->download_status ?? 'download_blocked'),
            'notes' => $source->download_basis,
            'audio' => ['current_asset_audio' => $exists ? 'unknown' : null, 'listening_status' => 'not_done', 'research_status' => 'not_done'],
            'caption_strategy' => null,
            'hashtags' => [],
            'platform_post_id' => null,
            'platform_post_uuid' => null,
            'planner_url' => null,
        ];
    }

    /** @param array<string, mixed> $r */
    private function markdown(array $r): string
    {
        $d = $r['delivery'];
        $lines = [
            '# Báo cáo nội dung '.str_replace('content-studio-', '', $r['campaign_id']),
            '',
            "**Đã tạo {$d['actual']['originals']}/{$d['target']['originals']}; đã tải {$d['actual']['downloaded_videos']}/{$d['target']['downloaded_videos']}** — ".($d['status'] === 'complete' ? 'đủ.' : 'còn thiếu.'),
            "Tạo lúc {$r['generated_at']} ({$r['timezone']}). Giao đủ file không đồng nghĩa đã duyệt hay đã đăng.",
            '',
        ];
        foreach (['schedule' => 'Nội dung của kênh', 'reup' => 'Video nguồn'] as $bucket => $heading) {
            $lines[] = "## {$heading}";
            $rows = array_filter($r['items'], fn ($i) => $i['bucket'] === $bucket);
            if ($rows === []) {
                $lines[] = 'Không có.';
            }
            foreach ($rows as $i) {
                $lines[] = '';
                $lines[] = '### '.($i['content']['title'] ?: $i['id']);
                $lines[] = '- Thời gian đăng: '.($i['publish_at'] ?? 'chưa có').($i['publish_time_reason'] ? " ({$i['publish_time_reason']})" : '');
                $lines[] = "- Trạng thái: {$i['schedule_status']}; quyền: {$i['rights_status']}".($i['qa_status'] ? "; QA: {$i['qa_status']}" : '');
                $lines[] = '- File: '.($i['src']['media_paths'] === [] ? 'không có' : implode(', ', $i['src']['media_paths']));
                $lines[] = '- Nguồn: '.($i['src']['source_urls'] === [] ? 'không có' : implode(', ', $i['src']['source_urls']));
                if ($i['planner_url']) {
                    $lines[] = "- Bài đăng: {$i['planner_url']}";
                }
                if ($i['content']['caption']) {
                    $lines[] = '';
                    $lines[] = '> '.str_replace("\n", "\n> ", $i['content']['caption']);
                }
            }
            $lines[] = '';
        }
        $lines[] = '## Vướng mắc';
        $problems = array_merge(
            array_map(fn ($b) => "- Bài #{$b['item_id']} ({$b['status']}): {$b['reason']}", $r['blockers']),
            array_map(fn ($s) => "- Thiếu bài {$s['slot']}: {$s['reason']}", $r['shortfalls']),
        );
        array_push($lines, ...($problems === [] ? ['Không có.'] : $problems));
        $week = $r['scorecard']['last_7_days']['totals'];
        $cost = $r['ai']['estimated_cost_usd'] === null ? 'chưa tính được (chưa khai giá)' : '$'.$r['ai']['estimated_cost_usd'];
        array_push($lines, '', '## Số liệu',
            "- 7 ngày: {$week['posts']} bài đăng, {$week['measured']} bài có số liệu, lượt xem trung bình ".($week['avg_views'] ?? 'chưa có').', tương tác '.($week['engagement_rate'] === null ? 'chưa có' : "{$week['engagement_rate']}%").($week['enough_data'] ? '' : ' (mẫu còn quá ít để kết luận)'),
            "- AI trong ngày: {$r['ai']['calls']} lần gọi, {$r['ai']['tokens_in']} + {$r['ai']['tokens_out']} token, chi phí {$cost}",
            "- Tồn đọng: {$r['backlog']['needs_review']} bài chờ duyệt, {$r['backlog']['ready_unpublished']} bài sẵn sàng chưa đăng",
            '',
        );

        return implode("\n", $lines);
    }
}
