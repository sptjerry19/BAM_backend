<?php

namespace Tests\Feature\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\RightsStatus;
use App\Enums\ContentStudio\RunStatus;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPipelineRun;
use App\Models\ContentStudio\ContentSource;
use App\Models\User;
use App\Services\ContentStudio\Ai\MockAiClient;
use App\Services\ContentStudio\Pipeline\ContentPipelineStarter;
use App\Services\ContentStudio\Planning\ContentPlanner;
use App\Services\ContentStudio\Publishers\ManualExportPublisher;
use App\Services\ContentStudio\Rights\RightsGate;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\VideoItemFactory;
use App\Services\ContentStudio\Video\VideoProducer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesContentItems;
use Tests\Concerns\MakesVideoSources;
use Tests\Concerns\UsesContentStudioDatabase;
use Tests\TestCase;

class VideoPipelineTest extends TestCase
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
    }

    private function date(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-30', 'Asia/Ho_Chi_Minh');
    }

    private function openAiAnswers(): void
    {
        config(['content-studio.ai.enabled' => true, 'services.openai.key' => 'sk-test-key-for-video']);
        Http::fake(['*/responses' => Http::response([
            'id' => 'resp_1', 'status' => 'completed', 'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'title' => 'Về giữa sân rồi mới đánh sớm', 'hook' => 'Hai bước để không bị trễ cầu',
                'caption' => 'Quan sát bước chân trong pha cầu này.', 'hashtags' => ['#caulong', '#footwork', '#jerrybadminton'],
                'segments' => [['id' => 0, 'text' => 'Trở về vị trí giữa sân.'], ['id' => 1, 'text' => 'Rồi đón cầu thật sớm.']],
                'review_reason' => null,
            ], JSON_UNESCAPED_UNICODE)]]]],
        ])]);
    }

    private function make(?ContentSource $source = null, array $args = []): ContentItem
    {
        $item = app(VideoItemFactory::class)->create($source ?? $this->storedSource(), $this->date(), ...$args);
        app(ContentPipelineStarter::class)->start($item);

        return $item->refresh();
    }

    public function test_a_licensed_source_becomes_a_ready_9_16_video_with_an_export_package(): void
    {
        $this->openAiAnswers();

        $item = $this->make();

        $this->assertSame(ContentStatus::Ready, $item->status, (string) $item->blocked_reason);
        $manifest = app(VideoProducer::class)->readManifest($item, 1);
        $this->assertSame([360, 640, 'h264', 'yuv420p', 'aac'], [
            $manifest['video']['width'], $manifest['video']['height'], $manifest['video']['video_codec'], $manifest['video']['pix_fmt'], $manifest['video']['audio_codec'],
        ]);
        $this->assertEqualsWithDelta(6.0, $manifest['video']['duration'], 0.2);
        $this->assertEqualsWithDelta(30, $manifest['video']['fps'], 0.1);
        $this->assertTrue($manifest['original_audio']);
        $this->assertSame([], $manifest['late_lines']);
        $this->assertSame(['Trở về vị trí giữa sân.', 'Rồi đón cầu thật sớm.'], array_column($item->script_json['segments'], 'text'));
        $this->assertStringContainsString('Nguồn video: Creator', $item->caption);

        $directory = app(ManualExportPublisher::class)->directory($item);
        Storage::disk('local')->assertExists("{$directory}/video.mp4");
        $report = json_decode(Storage::disk('local')->get("{$directory}/report.json"), true);
        $this->assertSame(['video', 'licensed', 'awaiting_manual_scheduling'], [$report['media_type'], $report['rights_status'], $report['schedule_status']]);
        $this->assertSame('voice_over+original', $report['audio']['current_asset_audio']);
        $this->assertSame(RunStatus::Succeeded, ContentPipelineRun::where('content_item_id', $item->id)->sole()->status);
    }

    public function test_the_original_sound_is_left_out_unless_the_licence_covers_it(): void
    {
        $this->openAiAnswers();
        $source = $this->storedSource();
        app(RightsGate::class)->change($source, RightsStatus::Licensed, $this->evidence(['allow_original_audio' => false]), 'test');

        $item = $this->make($source);

        $this->assertFalse(app(VideoProducer::class)->readManifest($item, 1)['original_audio']);
    }

    public function test_a_clip_can_be_a_part_of_the_source(): void
    {
        $this->openAiAnswers();

        $item = $this->make(args: ['start' => 1.0, 'end' => 5.0]);

        $this->assertEqualsWithDelta(4.0, app(VideoProducer::class)->readManifest($item, 1)['video']['duration'], 0.2);
    }

    public function test_sources_without_rights_or_a_file_cannot_become_posts(): void
    {
        foreach ([RightsStatus::RightsUnverified, RightsStatus::ReferenceOnly, RightsStatus::NotPermitted, RightsStatus::Expired] as $status) {
            $source = $this->storedSource(licensed: false);
            $source->forceFill(['rights_status' => $status])->save();

            try {
                app(VideoItemFactory::class)->create($source, $this->date());
                $this->fail("{$status->value} was accepted");
            } catch (VideoException $e) {
                $this->assertSame('blocked_rights', $e->reasonCode);
            }
        }
        $this->assertSame(0, ContentItem::count());
    }

    public function test_rights_withdrawn_before_rendering_block_the_item(): void
    {
        $this->openAiAnswers();
        $source = $this->storedSource();
        $item = app(VideoItemFactory::class)->create($source, $this->date());
        $source->forceFill(['rights_status' => 'not_permitted'])->save(); // bypasses the gate's own blocking

        app(ContentPipelineStarter::class)->start($item);

        $this->assertSame(ContentStatus::Blocked, $item->refresh()->status);
        $this->assertStringContainsString('blocked_rights', $item->blocked_reason);
        $this->assertNull(app(VideoProducer::class)->readManifest($item, 1), 'no footage was used');
        Http::assertNothingSent();
    }

    public function test_withdrawing_rights_later_blocks_the_ready_post_and_marks_its_package(): void
    {
        $this->openAiAnswers();
        $source = $this->storedSource();
        $item = $this->make($source);

        $blocked = app(RightsGate::class)->change($source->refresh(), RightsStatus::NotPermitted, [], 'admin:1');

        $this->assertSame([$item->id], $blocked);
        $this->assertSame(ContentStatus::Blocked, $item->refresh()->status);
        Storage::disk('local')->assertExists(app(ManualExportPublisher::class)->directory($item).'/DO-NOT-POST.txt');
    }

    public function test_an_expired_permission_stops_a_ready_post_from_being_exported_again(): void
    {
        $this->openAiAnswers();
        $source = $this->storedSource();
        $item = $this->make($source);

        $source->refresh()->forceFill(['license_evidence_json' => $this->evidence(['expires_at' => '2020-01-01'])])->save();

        $this->expectExceptionMessage('may not be exported');
        app(ManualExportPublisher::class)->export($item);
    }

    public function test_without_ai_the_item_is_blocked_and_nothing_is_sent(): void
    {
        Http::fake();

        $item = $this->make();

        $this->assertSame(ContentStatus::Blocked, $item->status);
        $this->assertStringContainsString('ai_unavailable', $item->blocked_reason);
        Http::assertNothingSent();
    }

    public function test_mock_ai_renders_a_preview_that_waits_for_review_and_cannot_be_approved(): void
    {
        $item = $this->make(args: ['mock' => true]);

        $this->assertSame(ContentStatus::NeedsReview, $item->status);
        $this->assertNotNull(app(VideoProducer::class)->readManifest($item, 1));
        $this->assertStringContainsString(MockAiClient::REVIEW_REASON, $item->blocked_reason);
        $this->artisan('content:approve', ['--content-id' => $item->id, '--reason' => 'x'])->expectsOutputToContain('MOCK')->assertExitCode(1);
    }

    public function test_a_silent_clip_needs_our_own_commentary(): void
    {
        $this->openAiAnswers();
        $silent = $this->storedSource(audio: false);

        $blocked = $this->make($silent);

        $this->assertSame(ContentStatus::Blocked, $blocked->status);
        $this->assertStringContainsString('no_speech', $blocked->blocked_reason);

        $commentary = [['start' => 0.5, 'end' => 3.0, 'text' => 'Chú ý bàn chân trụ.'], ['start' => 3.5, 'end' => 5.5, 'text' => 'Vợt đưa lên sớm.']];
        $item = $this->make($silent, ['start' => 0, 'end' => 5.9, 'commentary' => $commentary]);

        $this->assertSame(ContentStatus::Ready, $item->status, (string) $item->blocked_reason);
        $this->assertSame('commentary', $item->script_json['mode']);
        $this->assertSame(['Chú ý bàn chân trụ.', 'Vợt đưa lên sớm.'], array_column($item->script_json['segments'], 'text'), 'our words are not rewritten');
    }

    public function test_unsure_speech_and_a_voice_that_does_not_fit_go_to_review(): void
    {
        $this->openAiAnswers();
        $this->fakeTranscriber(logprob: -1.6);
        $this->fakeVoice(5.0); // far longer than the ~2.5s slots

        $item = $this->make();

        $this->assertSame(ContentStatus::NeedsReview, $item->status);
        foreach (['voice_timing', 'voice_cut', 'transcript_confidence'] as $code) {
            $this->assertStringContainsString($code, $item->blocked_reason);
        }
    }

    public function test_a_retried_video_keeps_its_translation(): void
    {
        $this->openAiAnswers();
        $item = $this->make();
        $item->forceFill(['status' => ContentStatus::Failed])->save();

        $this->artisan('content:retry', ['--content-id' => $item->id])->assertExitCode(0);

        $this->assertSame(ContentStatus::Ready, $item->refresh()->status, (string) $item->blocked_reason);
        Http::assertSentCount(1);
    }

    public function test_the_slot_holds_one_video_and_a_failed_one_makes_room_for_a_carousel(): void
    {
        $source = $this->storedSource();
        $first = app(VideoItemFactory::class)->create($source, $this->date(), 0, 4);

        try {
            app(VideoItemFactory::class)->create($this->storedSource(), $this->date());
            $this->fail('a second video was accepted');
        } catch (VideoException $e) {
            $this->assertSame('slot_taken', $e->reasonCode);
        }

        $planner = app(ContentPlanner::class);
        $planner->plan($this->date(), new MockAiClient);
        $this->assertSame(1, ContentItem::where('slot', 'tutorial')->count(), 'a live video keeps the slot');

        app(ContentStateMachine::class)->transition($first, ContentStatus::Failed, 'render failed');
        $planner->plan($this->date(), new MockAiClient);

        $fallback = ContentItem::where('slot', 'tutorial')->where('content_type', 'carousel')->sole();
        $this->assertSame($first->id, $fallback->replaces_item_id);
    }

    public function test_the_review_api_streams_the_video_to_an_admin_only(): void
    {
        $this->openAiAnswers();
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        $admin = User::create(['name' => 'Admin', 'email' => 'a@example.test', 'password' => 'test-password', 'role' => 'admin']);
        $item = $this->make();
        $url = "/api/admin/content-studio/contents/{$item->id}";

        $this->getJson("{$url}/video")->assertUnauthorized();
        $token = auth('api')->login($admin);

        $this->withToken($token)->getJson("{$url}/review")->assertOk()
            ->assertJsonPath('data.render.type', 'video')->assertJsonPath('data.render.video', true)
            ->assertJsonPath('data.render.images', [])->assertJsonCount(2, 'data.segments');
        $response = $this->withToken($token)->get("{$url}/video")->assertOk()->assertHeader('Content-Type', 'video/mp4');
        $this->assertSame(app(VideoProducer::class)->readManifest($item, 1)['video']['sha256'], hash('sha256', $response->streamedContent()));
    }
}
