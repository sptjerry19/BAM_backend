<?php

namespace Tests\Feature\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\RightsStatus;
use App\Enums\ContentStudio\RunStatus;
use App\Jobs\ContentStudio\TranslateVideo;
use App\Models\ContentStudio\ContentAsset;
use App\Models\ContentStudio\ContentEvent;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Pipeline\ContentPipelineStarter;
use App\Services\ContentStudio\Publishers\ManualExportPublisher;
use App\Services\ContentStudio\Quality\QualityGate;
use App\Services\ContentStudio\Rights\RightsGate;
use App\Services\ContentStudio\Sources\SafeHttpFetcher;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\Video\SourceLibrary;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\VideoItemFactory;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesContentItems;
use Tests\Concerns\MakesVideoSources;
use Tests\Concerns\UsesContentStudioDatabase;
use Tests\TestCase;

/** Dead ends found in review: every refused or failed thing must stay recoverable, and rights stay enforced. */
class VideoRecoveryTest extends TestCase
{
    use MakesContentItems;
    use MakesVideoSources;
    use UsesContentStudioDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakeStorage();
        $this->useVideoTools();
        $this->fakeTranscriber();
        $this->fakeVoice();
        $this->app->instance(SafeHttpFetcher::class, new SafeHttpFetcher(fn () => ['93.184.216.34']));
    }

    private function date(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-30', 'Asia/Ho_Chi_Minh');
    }

    private function library(): SourceLibrary
    {
        return app(SourceLibrary::class);
    }

    private function readyVideo(ContentSource $source): ContentItem
    {
        config(['content-studio.ai.enabled' => true, 'services.openai.key' => 'sk-test-key-for-video']);
        Http::fake(['*/responses' => Http::response([
            'id' => 'resp_1', 'status' => 'completed', 'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'title' => 'Về giữa sân sau mỗi cú đánh', 'hook' => 'Bạn đứng ở đâu sau cú đánh?', 'caption' => 'Quan sát bước chân.',
                'hashtags' => ['#caulong', '#footwork', '#jerrybadminton'], 'review_reason' => null,
                'segments' => [['id' => 0, 'text' => 'Về giữa sân.'], ['id' => 1, 'text' => 'Đón cầu sớm.']],
            ], JSON_UNESCAPED_UNICODE)]]]],
        ])]);
        $item = app(VideoItemFactory::class)->create($source, $this->date());
        app(ContentPipelineStarter::class)->start($item);
        $this->assertSame(ContentStatus::Ready, $item->refresh()->status, (string) $item->blocked_reason);

        return $item;
    }

    public function test_a_long_tool_error_still_fits_the_reason_column(): void
    {
        $item = $this->cleanItem();

        app(ContentStateMachine::class)->transition($item, ContentStatus::Failed, str_repeat('ffmpeg lỗi rất dài ', 60));

        $this->assertSame(255, mb_strlen($item->refresh()->blocked_reason));
    }

    public function test_a_blocked_or_cancelled_clip_can_be_planned_again_but_a_failed_one_is_retried(): void
    {
        $source = $this->storedSource();
        $factory = app(VideoItemFactory::class);
        $states = app(ContentStateMachine::class);

        $first = $factory->create($source, $this->date());
        $states->transition($first, ContentStatus::Blocked, 'no_speech');
        $second = $factory->create($source, $this->date());
        $this->assertNotSame($first->id, $second->id);

        $states->transition($second, ContentStatus::Failed, 'render failed');
        try {
            $factory->create($source, $this->date());
            $this->fail('a failed item was duplicated');
        } catch (VideoException $e) {
            $this->assertSame('duplicate', $e->reasonCode);
        }

        $states->transition($second->refresh(), ContentStatus::Cancelled, 'x');
        $this->assertNotNull($factory->create($source, $this->date()));
    }

    public function test_withdrawing_only_the_original_sound_blocks_the_videos_that_contain_it(): void
    {
        $source = $this->storedSource();
        $item = $this->readyVideo($source);

        $blocked = app(RightsGate::class)->change($source->refresh(), RightsStatus::Licensed, $this->evidence(['allow_original_audio' => false]), 'admin:1');

        $this->assertSame([$item->id], $blocked);
        $this->assertSame(ContentStatus::Blocked, $item->refresh()->status);
        Storage::disk('local')->assertExists(app(ManualExportPublisher::class)->directory($item).'/DO-NOT-POST.txt');
    }

    public function test_the_gate_and_the_export_refuse_sound_that_is_no_longer_covered(): void
    {
        $source = $this->storedSource();
        $item = $this->readyVideo($source);
        // changed behind the gate's back, so only the later checks can catch it
        $source->refresh()->forceFill(['license_evidence_json' => $this->evidence(['allow_original_audio' => false])])->save();

        $this->assertContains('original_audio', array_column(app(QualityGate::class)->evaluate($item)->failed(), 'code'));
        $this->expectExceptionMessage('does not cover');
        app(ManualExportPublisher::class)->export($item);
    }

    public function test_the_daily_check_blocks_posts_whose_permission_ran_out(): void
    {
        $source = $this->storedSource();
        app(RightsGate::class)->change($source, RightsStatus::Licensed, $this->evidence(['expires_at' => now()->addDays(3)->toDateString()]), 'test');
        $item = $this->readyVideo($source->refresh());

        $this->artisan('content:check-rights')->expectsOutputToContain('blocked items: 0')->assertExitCode(0);
        $this->travel(5)->days();
        $this->artisan('content:check-rights')->expectsOutputToContain('blocked items: 1')->assertExitCode(0);

        $this->assertSame(ContentStatus::Blocked, $item->refresh()->status);
        $this->assertSame(RightsStatus::Expired, $source->refresh()->rights_status);
        Storage::disk('local')->assertExists(app(ManualExportPublisher::class)->directory($item).'/DO-NOT-POST.txt');
        $this->assertSame(0, ContentEvent::where('action', 'source.rights_lost_after_publish')->count());
    }

    public function test_an_outage_is_retried_later_and_a_blocked_source_only_on_request(): void
    {
        Http::swap(new Factory);
        Http::fake(['https://files.example/busy.mp4' => Http::response('busy', 503), 'https://files.example/page' => Http::response('<html>', 200, ['Content-Type' => 'text/html'])]);
        $busy = $this->library()->register('https://files.example/busy.mp4');
        $page = $this->library()->register('https://files.example/page');

        foreach ([[$busy, true], [$page, false]] as [$source, $retryable]) {
            try {
                $this->library()->download($source);
                $this->fail('nothing was refused');
            } catch (VideoException $e) {
                $this->assertSame($retryable, $e->retryable, $e->getMessage());
            }
        }

        $busy->update(['download_status' => 'download_failed']);
        $this->artisan('content:discover-videos', ['--dry-run' => true])->expectsOutputToContain('waiting: 0');
        $this->travel(13)->hours();
        $this->artisan('content:discover-videos', ['--dry-run' => true])->expectsOutputToContain('waiting: 1');
        $this->artisan('content:discover-videos', ['--source-id' => $page->id, '--dry-run' => true])->expectsOutputToContain('waiting: 1');
    }

    public function test_a_duplicate_download_is_recorded_as_blocked(): void
    {
        $bytes = file_get_contents($this->videoFile(2));
        Http::swap(new Factory);
        // a new response per request: a shared fake body is already consumed the second time
        Http::fake(['https://files.example/*' => fn () => Http::response($bytes, 200, ['Content-Type' => 'video/mp4'])]);
        $first = $this->library()->register('https://files.example/a.mp4');
        $second = $this->library()->register('https://files.example/b.mp4');
        $this->library()->download($first);
        $second->update(['download_status' => 'queued']);

        try {
            $this->library()->download($second);
            $this->fail('the duplicate was stored');
        } catch (VideoException $e) {
            $this->assertSame('duplicate_file', $e->reasonCode);
        }

        $this->assertSame('download_blocked', $second->refresh()->download_status);
        $this->assertSame(1, ContentEvent::where('action', 'source.download_blocked')->count());
    }

    public function test_a_file_is_replaced_only_while_no_rights_are_recorded_on_it(): void
    {
        $source = $this->storedSource(licensed: false);
        $old = $this->library()->asset($source);

        $new = $this->library()->ingest($source, $this->videoFile(3, tone: 1200), 'corrected file');

        $this->assertSame([$new->id], ContentAsset::where('source_id', $source->id)->pluck('id')->all());
        $this->assertNotSame($old->checksum_sha256, $new->checksum_sha256);
        Storage::disk('local')->assertExists($new->path);

        app(RightsGate::class)->change($source->refresh(), RightsStatus::Licensed, $this->evidence(), 'test');
        try {
            $this->library()->ingest($source, $this->videoFile(4, tone: 1500), 'another file');
            $this->fail('licensed footage was swapped');
        } catch (VideoException $e) {
            $this->assertSame('has_licensed_file', $e->reasonCode);
        }
        $this->assertSame($new->checksum_sha256, $this->library()->asset($source)->checksum_sha256);
    }

    public function test_pruning_spares_files_that_ever_had_rights_or_were_used(): void
    {
        $downgraded = $this->storedSource();
        app(RightsGate::class)->change($downgraded, RightsStatus::ReferenceOnly, [], 'test');
        $used = $this->storedSource(licensed: false);
        $this->cleanItem()->sources()->attach($used->id, ['usage' => 'asset']);
        $never = $this->storedSource(licensed: false);

        $this->travel(60)->days();

        $this->assertSame([$never->id], $this->library()->prune());
        $this->assertNotNull($this->library()->asset($downgraded));
        $this->assertNotNull($this->library()->asset($used));
    }

    public function test_the_translation_gets_room_for_a_long_script_and_time_to_retry(): void
    {
        $source = $this->storedSource();
        $this->readyVideo($source);

        Http::assertSent(fn ($request) => $request['max_output_tokens'] === 4000 + 2 * 170);
        $job = new TranslateVideo('x');
        $this->assertGreaterThan(3 * config('content-studio.video.script_timeout_seconds'), $job->timeout);
        $this->assertLessThan(config('queue.connections.redis.retry_after'), $job->timeout + config('content-studio.steps.lease_grace_seconds'));
    }

    public function test_a_made_video_always_starts_its_pipeline(): void
    {
        $source = $this->storedSource();

        $this->artisan('content:make-video', ['--source-id' => $source->id, '--date' => '2026-11-30', '--mock-ai' => true])
            ->expectsOutputToContain('pipeline started')->assertExitCode(0);

        $item = ContentItem::where('content_type', 'video')->sole();
        $this->assertSame(RunStatus::Succeeded, $item->runs()->sole()->status);
    }
}
