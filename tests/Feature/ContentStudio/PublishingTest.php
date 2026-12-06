<?php

namespace Tests\Feature\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Ops\AutomationGate;
use App\Services\ContentStudio\Pipeline\ContentPipelineStarter;
use App\Services\ContentStudio\Publishing\PublicationDispatcher;
use App\Services\ContentStudio\Publishing\PublicationService;
use App\Services\ContentStudio\Publishing\PublicationSync;
use App\Services\ContentStudio\Publishing\PublishException;
use App\Services\ContentStudio\Review\ContentReview;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\FakesTikTok;
use Tests\Concerns\MakesContentItems;
use Tests\Concerns\UsesContentStudioDatabase;
use Tests\TestCase;

class PublishingTest extends TestCase
{
    use FakesTikTok;
    use MakesContentItems;
    use UsesContentStudioDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakeStorage();
        $this->configureTikTok();
        $this->connectedAccount();
    }

    private function ready(): ContentItem
    {
        $item = $this->cleanItem();
        app(ContentPipelineStarter::class)->start($item);
        $this->assertSame(ContentStatus::Ready, $item->refresh()->status);

        return $item;
    }

    /** @return array<string, mixed> */
    private function consent(ContentItem $item, array $over = []): array
    {
        return $over + [
            'lock_version' => $item->lock_version, 'render_version' => 1, 'accepted' => [], 'consent' => true,
            'privacy_level' => 'PUBLIC_TO_EVERYONE', 'title' => 'Tiêu đề ngắn', 'caption' => 'Mẹo nhỏ cho người chơi.', 'allow_comment' => true,
        ];
    }

    private function schedule(?ContentItem $item = null, array $over = []): ContentPublication
    {
        $item ??= $this->ready();

        return app(PublicationService::class)->schedule($item, $this->consent($item, $over), 'admin:1');
    }

    private function dispatch(): array
    {
        return app(PublicationDispatcher::class)->dispatchDue();
    }

    private function refusal(ContentItem $item, array $over): string
    {
        try {
            $this->schedule($item, $over);
        } catch (PublishException $e) {
            return $e->reasonCode.': '.$e->getMessage();
        }
        $this->fail('the post was accepted');
    }

    private function assertState(ContentPublication $publication, PublicationStatus $status, ContentStatus $item): void
    {
        $publication->refresh();
        $this->assertSame($status, $publication->status, (string) $publication->error_message);
        $this->assertSame($item, $publication->item->refresh()->status);
    }

    public function test_scheduling_only_queues_and_nothing_is_sent_before_its_time(): void
    {
        $item = $this->ready();

        $publication = $this->schedule($item, ['scheduled_at' => now()->addHours(3)->toIso8601String()]);
        $report = $this->dispatch();

        $this->assertSame(0, $report['sent']);
        $this->assertState($publication, PublicationStatus::Pending, ContentStatus::Ready);
        $this->assertNotNull($item->refresh()->scheduled_at);
        $this->assertSame('admin:1', $publication->consent_by);
        $this->assertCount(0, $this->sentTo('/init/'));
    }

    public function test_consent_and_tiktok_rules_are_enforced_before_anything_is_queued(): void
    {
        $item = $this->ready();
        $this->answer('/v2/post/publish/creator_info/query/', fn () => $this->tiktokOk([
            'privacy_level_options' => ['PUBLIC_TO_EVERYONE', 'SELF_ONLY'], 'comment_disabled' => true,
        ]));

        foreach ([
            'consented' => ['consent' => false],
            'privacy' => ['privacy_level' => 'FOLLOWER_OF_CREATOR'],
            'comment is switched off' => ['allow_comment' => true],
            'promotes yourself' => ['allow_comment' => false, 'commercial' => true],
            'cannot be set to private' => ['allow_comment' => false, 'commercial' => true, 'branded_content' => true, 'privacy_level' => 'SELF_ONLY'],
            'title is longer' => ['allow_comment' => false, 'title' => str_repeat('a', 91)],
            'unsupported claim' => ['allow_comment' => false, 'caption' => 'Cách này tốt nhất cho mọi người.'],
        ] as $expected => $change) {
            $this->assertStringContainsString($expected, $this->refusal($item, $change));
        }
        $this->assertStringContainsString('item_changed', $this->refusal($item, ['lock_version' => 99]));
        $this->assertStringContainsString('bad_time', $this->refusal($item, ['scheduled_at' => now()->subHour()->toIso8601String()]));
        $this->assertSame(0, ContentPublication::count());
    }

    public function test_one_item_has_one_live_publication(): void
    {
        $item = $this->ready();
        $this->schedule($item);

        $this->assertStringContainsString('already_planned', $this->refusal($item->refresh(), []));
        $this->assertSame(1, ContentPublication::count());
    }

    public function test_a_photo_post_is_sent_with_the_chosen_options_and_jpeg_links_that_work(): void
    {
        $publication = $this->schedule(null, ['commercial' => true, 'your_brand' => true]);

        $this->assertSame(1, $this->dispatch()['sent']);
        $this->assertState($publication, PublicationStatus::Processing, ContentStatus::Scheduled);
        $this->assertSame('p_pub_url~v2.123', $publication->publish_id);

        $body = $this->sentTo('/v2/post/publish/content/init/')[0]->data();
        $this->assertSame(['PHOTO', 'DIRECT_POST', 'PULL_FROM_URL', 0], [$body['media_type'], $body['post_mode'], $body['source_info']['source'], $body['source_info']['photo_cover_index']]);
        $this->assertSame([
            'privacy_level' => 'PUBLIC_TO_EVERYONE', 'disable_comment' => false, 'brand_content_toggle' => false, 'brand_organic_toggle' => true,
            'title' => 'Tiêu đề ngắn', 'description' => 'Mẹo nhỏ cho người chơi.', 'auto_add_music' => false,
        ], $body['post_info']);
        $this->assertCount(5, $body['source_info']['photo_images']);

        // what TikTok would fetch: a signed JPEG on our domain
        $url = $body['source_info']['photo_images'][0];
        $this->assertStringStartsWith("https://jbam.test/api/content-media/{$publication->id}/01.jpg?expires=", $url);
        $path = substr($url, strlen('https://jbam.test'));
        $response = $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $size = getimagesizefromstring($response->streamedContent());
        $this->assertSame([1080, 1920, IMAGETYPE_JPEG], [$size[0], $size[1], $size[2]]);

        $this->getJson(strtok($path, '?'))->assertForbidden();
        $this->getJson(str_replace('/01.jpg', '/02.jpg', $path))->assertForbidden();
        $this->travel(3)->hours();
        $this->getJson($path)->assertForbidden();
    }

    public function test_media_is_served_only_while_the_post_is_in_flight(): void
    {
        $publication = $this->schedule();
        $this->dispatch();
        $path = substr($this->sentTo('/content/init/')[0]['source_info']['photo_images'][0], strlen('https://jbam.test'));

        $publication->refresh()->update(['status' => PublicationStatus::Published]);

        $this->get($path)->assertNotFound();
    }

    public function test_a_video_is_pulled_from_us_and_labelled_as_ai_generated(): void
    {
        $item = $this->videoItem();
        $publication = $this->schedule($item, ['allow_duet' => true, 'ai_generated' => true]);

        $this->dispatch();

        $this->assertState($publication, PublicationStatus::Processing, ContentStatus::Scheduled);
        $body = $this->sentTo('/v2/post/publish/video/init/')[0]->data();
        $this->assertSame('PULL_FROM_URL', $body['source_info']['source']);
        $this->assertStringContainsString('/video.mp4?expires=', $body['source_info']['video_url']);
        $this->assertSame([true, false, true, 'Mẹo nhỏ cho người chơi.'], [
            $body['post_info']['is_aigc'], $body['post_info']['disable_duet'], $body['post_info']['disable_stitch'], $body['post_info']['title'],
        ]);
    }

    public function test_published_comes_only_from_tiktok_and_the_post_id_follows_moderation(): void
    {
        $publication = $this->schedule();
        $this->dispatch();
        $sync = app(PublicationSync::class);

        $this->assertSame(0, $sync->sync()['published']);
        $this->assertState($publication, PublicationStatus::Processing, ContentStatus::Scheduled);

        $this->answer('/status/fetch/', fn () => $this->tiktokOk(['status' => 'PUBLISH_COMPLETE']));
        $this->assertSame(1, $sync->sync()['published']);
        $this->assertState($publication, PublicationStatus::Published, ContentStatus::Published);
        $this->assertNull($publication->provider_post_id);

        // a 19 digit id must survive as text
        $this->answer('/status/fetch/', fn () => Http::response('{"data":{"status":"PUBLISH_COMPLETE","publicaly_available_post_id":[7480000000000000123]},"error":{"code":"ok"}}'));
        $this->answer('/v2/video/query/', fn () => $this->tiktokOk(['videos' => [['id' => '7480000000000000123', 'share_url' => 'https://www.tiktok.com/@jerrybadminton/photo/7480000000000000123']]]));
        $this->assertSame(1, $sync->sync()['post_ids']);
        $publication->refresh();
        $this->assertSame('7480000000000000123', $publication->provider_post_id);
        $this->assertStringContainsString('7480000000000000123', $publication->public_url);
    }

    public function test_a_processing_failure_returns_the_item_to_ready(): void
    {
        $publication = $this->schedule();
        $this->dispatch();
        $this->answer('/status/fetch/', fn () => $this->tiktokOk(['status' => 'FAILED', 'fail_reason' => 'picture_size_check_failed']));

        app(PublicationSync::class)->sync();

        $this->assertState($publication, PublicationStatus::Failed, ContentStatus::Ready);
        $this->assertSame('picture_size_check_failed', $publication->error_code);
        $this->assertNull($publication->item->scheduled_at);
    }

    public function test_an_unclear_answer_becomes_unknown_and_is_never_sent_again(): void
    {
        // counted here: the HTTP fake does not record a request that ended in an exception
        $attempts = 0;
        foreach ([fn () => $this->tiktokError(503, 'internal_error'), fn () => throw new ConnectionException('timed out')] as $failure) {
            $this->answer('/content/init/', function () use ($failure, &$attempts) {
                $attempts++;

                return $failure();
            });
            $publication = $this->schedule();

            $this->dispatch();
            $this->dispatch();
            $this->travel(10)->minutes();
            $this->dispatch();

            $this->assertState($publication, PublicationStatus::Unknown, ContentStatus::PublishUnknown);
        }
        $this->assertSame(2, $attempts, 'one attempt per post');
    }

    public function test_a_person_settles_an_unknown_post_either_way(): void
    {
        $this->answer('/content/init/', fn () => $this->tiktokError(500, 'internal_error'));
        $posted = $this->schedule();
        $notPosted = $this->schedule();
        $this->dispatch();
        $service = app(PublicationService::class);

        $service->resolve($posted->refresh(), true, 'https://www.tiktok.com/@jerrybadminton/photo/7480000000000000999', 'admin:1');
        $service->resolve($notPosted->refresh(), false, null, 'admin:1');

        $this->assertState($posted, PublicationStatus::Published, ContentStatus::Published);
        $this->assertSame('7480000000000000999', $posted->provider_post_id);
        $this->assertState($notPosted, PublicationStatus::Failed, ContentStatus::Ready);
        $this->assertNotNull($this->schedule($notPosted->item->refresh()), 'it may be planned again, with new consent');
    }

    public function test_refusals_keep_the_item_ready_and_say_why(): void
    {
        foreach ([
            [403, 'unaudited_client_can_only_post_to_private_accounts', PublicationStatus::Blocked],
            [403, 'url_ownership_unverified', PublicationStatus::Blocked],
            [400, 'invalid_param', PublicationStatus::Failed],
            [429, 'rate_limit_exceeded', PublicationStatus::Pending],
        ] as [$status, $code, $expected]) {
            $this->answer('/content/init/', fn () => $this->tiktokError($status, $code));
            $publication = $this->schedule();

            $this->dispatch();

            $this->assertState($publication, $expected, ContentStatus::Ready);
            $this->assertSame($code, $publication->error_code);
            $publication->update(['status' => PublicationStatus::Cancelled]);
        }
    }

    public function test_rate_limits_are_retried_a_bounded_number_of_times(): void
    {
        config(['content-studio.publish.max_attempts' => 3]);
        $this->answer('/content/init/', fn () => $this->tiktokError(429, 'rate_limit_exceeded'));
        $publication = $this->schedule();

        foreach (range(1, 6) as $i) {
            $this->dispatch();
            $this->travel(5)->minutes();
        }

        $this->assertState($publication, PublicationStatus::Failed, ContentStatus::Ready);
        $this->assertCount(3, $this->sentTo('/content/init/'));
    }

    public function test_a_revoked_token_is_refreshed_once_then_sent(): void
    {
        $calls = 0;
        $this->answer('/content/init/', function () use (&$calls) {
            return ++$calls === 1 ? $this->tiktokError(401, 'access_token_invalid') : $this->tiktokOk(['publish_id' => 'p_pub_url~v2.9']);
        });
        $publication = $this->schedule();

        $this->dispatch();
        $this->assertState($publication, PublicationStatus::Pending, ContentStatus::Ready);
        $this->dispatch();

        $this->assertState($publication, PublicationStatus::Processing, ContentStatus::Scheduled);
        $this->assertSame('Bearer act.access-2', $this->sentTo('/content/init/')[1]->header('Authorization')[0]);
    }

    public function test_pause_holds_posts_and_a_post_far_past_its_time_is_not_sent(): void
    {
        $publication = $this->schedule();
        app(AutomationGate::class)->pause('test');

        $this->assertSame('automation is paused', $this->dispatch()['held']);
        $this->assertState($publication, PublicationStatus::Pending, ContentStatus::Ready);

        $this->travel(3)->hours();
        app(AutomationGate::class)->resume('test');
        $report = $this->dispatch();

        $this->assertSame([1, 0], [$report['missed'], $report['sent']]);
        $this->assertState($publication, PublicationStatus::Missed, ContentStatus::Ready);
        $this->assertCount(0, $this->sentTo('/content/init/'));
    }

    public function test_changes_after_consent_stop_the_post(): void
    {
        $rerendered = $this->schedule();
        $rerendered->item->forceFill(['brief_json' => ['render_version' => 2] + $rerendered->item->brief_json])->save();
        $cancelled = $this->schedule();
        app(ContentReview::class)->cancel($cancelled->item, 'không đăng nữa', 'admin:1');
        $this->assertSame(PublicationStatus::Cancelled, $cancelled->refresh()->status);

        $broken = $this->schedule();
        $manifest = json_decode(Storage::disk('local')->get("content-studio/items/{$broken->content_item_id}/v1/manifest.json"), true);
        Storage::disk('local')->put($manifest['slides'][0]['path'], 'changed');

        $this->dispatch();

        $this->assertState($rerendered, PublicationStatus::Failed, ContentStatus::Ready);
        $this->assertSame('content_changed', $rerendered->error_code);
        $this->assertState($broken, PublicationStatus::Failed, ContentStatus::Ready);
        $this->assertSame('quality_changed', $broken->error_code);
        $this->assertCount(0, $this->sentTo('/content/init/'));
    }

    public function test_the_creator_settings_are_checked_again_when_sending(): void
    {
        $publication = $this->schedule();
        $this->answer('/creator_info/query/', fn () => $this->tiktokOk(['privacy_level_options' => ['SELF_ONLY']]));

        $this->dispatch();

        $this->assertState($publication, PublicationStatus::Failed, ContentStatus::Ready);
        $this->assertSame('invalid_options', $publication->error_code);
        $this->assertCount(0, $this->sentTo('/content/init/'));
    }

    public function test_stuck_and_endless_posts_end_as_unknown(): void
    {
        $stuck = $this->schedule();
        $stuck->update(['status' => PublicationStatus::Sending]);
        $stuck->item->forceFill(['status' => ContentStatus::Scheduling])->save();
        $early = $this->schedule();
        $early->update(['status' => PublicationStatus::Sending]); // died before the request
        $endless = $this->schedule();
        $endless->update(['status' => PublicationStatus::Processing, 'publish_id' => 'x', 'sent_at' => now()]);
        $endless->item->forceFill(['status' => ContentStatus::Scheduled])->save();

        $this->travel(25)->hours();
        app(PublicationSync::class)->sync();

        $this->assertState($stuck, PublicationStatus::Unknown, ContentStatus::PublishUnknown);
        $this->assertState($early, PublicationStatus::Pending, ContentStatus::Ready);
        $this->assertState($endless, PublicationStatus::Unknown, ContentStatus::PublishUnknown);
    }

    private function videoItem(): ContentItem
    {
        $source = $this->newsSource(['bucket' => 'reup', 'trust' => null]);
        $source->forceFill(['rights_status' => 'owned', 'license_evidence_json' => [
            'granted_by' => 'self', 'evidence' => 'own footage', 'platforms' => ['tiktok'], 'allow_edit' => true, 'allow_commercial' => true,
        ]])->save();
        $item = $this->cleanItem(over: ['content_type' => 'video', 'script_json' => ['segments' => [['start' => 0, 'end' => 2, 'text' => 'Về giữa sân.']]]]);
        $item->sources()->attach($source->id, ['usage' => 'asset']);

        $dir = "content-studio/items/{$item->id}/v1";
        Storage::disk('local')->put("{$dir}/video.mp4", 'video-bytes');
        Storage::disk('local')->put("{$dir}/manifest.json", json_encode(['version' => 1, 'original_audio' => false, 'late_lines' => [], 'cut_lines' => [], 'video' => [
            'path' => "{$dir}/video.mp4", 'sha256' => hash('sha256', 'video-bytes'), 'bytes' => 11, 'duration' => 15.0, 'width' => 1080, 'height' => 1920,
            'video_codec' => 'h264', 'pix_fmt' => 'yuv420p', 'fps' => 30, 'audio_codec' => 'aac',
        ]]));
        $item->forceFill(['status' => ContentStatus::Ready])->save();

        return $item;
    }
}
