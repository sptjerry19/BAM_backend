<?php

namespace Tests\Feature\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Models\ContentStudio\ContentChannelMetric;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentMetricSnapshot;
use App\Models\ContentStudio\ContentPublication;
use App\Models\User;
use App\Services\ContentStudio\Pipeline\ContentPipelineStarter;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\FakesTikTok;
use Tests\Concerns\MakesContentItems;
use Tests\Concerns\UsesContentStudioDatabase;
use Tests\TestCase;

class PublishingApiAndReportTest extends TestCase
{
    use FakesTikTok;
    use MakesContentItems;
    use UsesContentStudioDatabase;

    private const BASE = '/api/admin/content-studio';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakeStorage();
        $this->configureTikTok();
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@example.test', 'password' => 'test-password', 'role' => 'admin']);
    }

    private function asAdmin(): self
    {
        auth('api')->forgetUser();

        return $this->withToken(auth('api')->login($this->admin));
    }

    private function ready(): ContentItem
    {
        $item = $this->cleanItem();
        app(ContentPipelineStarter::class)->start($item);

        return $item->refresh();
    }

    public function test_every_publishing_endpoint_requires_an_admin(): void
    {
        $item = $this->ready();
        foreach ([
            ['getJson', "/contents/{$item->id}/publish"], ['postJson', "/contents/{$item->id}/publications"], ['postJson', "/contents/{$item->id}/publications/manual"],
            ['getJson', '/publications'], ['postJson', '/publications/1/cancel'], ['postJson', '/publications/1/resolve'], ['postJson', '/publications/1/metrics'], ['getJson', '/analytics'],
        ] as [$method, $path]) {
            $this->{$method}(self::BASE.$path)->assertUnauthorized();
        }
    }

    public function test_the_publish_screen_gets_what_tiktok_requires_it_to_show(): void
    {
        $this->connectedAccount();
        $item = $this->ready();

        $this->asAdmin()->getJson(self::BASE."/contents/{$item->id}/publish")->assertOk()
            ->assertJsonPath('data.health.ready', true)
            ->assertJsonPath('data.creator.creator_nickname', 'Jerry Badminton')
            ->assertJsonPath('data.creator.privacy_level_options.0', 'PUBLIC_TO_EVERYONE')
            ->assertJsonPath('data.media_type', 'photo')
            ->assertJsonPath('data.lock_version', $item->lock_version)
            ->assertJsonPath('data.publication', null)
            ->assertJsonMissingPath('data.defaults.privacy_level');
    }

    public function test_without_tiktok_the_screen_shows_the_blockers_and_manual_posting_still_works(): void
    {
        config(['content-studio.tiktok.enabled' => false]);
        $item = $this->ready();
        $url = self::BASE."/contents/{$item->id}";

        $this->asAdmin()->getJson("{$url}/publish")->assertOk()->assertJsonPath('data.health.ready', false)->assertJsonPath('data.creator', null);
        $this->asAdmin()->postJson("{$url}/publications", [
            'lock_version' => $item->lock_version, 'render_version' => 1, 'accepted' => [], 'consent' => true, 'privacy_level' => 'SELF_ONLY',
        ])->assertStatus(422)->assertJsonPath('data.code', 'tiktok_not_ready');
        $this->asAdmin()->getJson(self::BASE.'/overview')->assertOk()->assertJsonPath('data.publishing.tiktok.ready', false);

        $manual = ['lock_version' => $item->lock_version, 'url' => 'https://www.tiktok.com/@jerrybadminton/photo/7480000000000000001'];
        $this->asAdmin()->postJson("{$url}/publications/manual", ['lock_version' => $item->lock_version, 'url' => 'https://evil.example/x'])
            ->assertStatus(422)->assertJsonPath('data.code', 'bad_url');
        $id = $this->asAdmin()->postJson("{$url}/publications/manual", $manual)->assertCreated()->json('data.id');
        $this->assertSame(ContentStatus::Published, $item->refresh()->status);

        $other = $this->ready();
        $this->asAdmin()->postJson(self::BASE."/contents/{$other->id}/publications/manual", ['lock_version' => $other->lock_version] + $manual)
            ->assertStatus(409)->assertJsonPath('data.code', 'duplicate_post');

        $this->asAdmin()->postJson(self::BASE."/publications/{$id}/metrics", [])->assertStatus(422);
        $this->asAdmin()->postJson(self::BASE."/publications/{$id}/metrics", ['views' => -1])->assertStatus(422);
        $this->asAdmin()->postJson(self::BASE."/publications/{$id}/metrics", ['views' => 1200, 'likes' => 60, 'comments' => 12, 'shares' => 6, 'completion_rate' => 41.5])->assertCreated();
        $this->assertSame(ContentStatus::Measured, $item->refresh()->status);

        $this->asAdmin()->getJson(self::BASE.'/publications')->assertOk()
            ->assertJsonPath('data.0.metrics.views', 1200)->assertJsonPath('data.0.provider', 'manual');
        $this->asAdmin()->getJson(self::BASE.'/analytics?range=7')->assertOk()
            ->assertJsonPath('data.totals.posts', 1)->assertJsonPath('data.totals.avg_views', 1200)
            ->assertJsonPath('data.totals.engagement_rate', 6.5)->assertJsonPath('data.totals.enough_data', false);
    }

    public function test_consent_must_be_a_real_yes(): void
    {
        $this->connectedAccount();
        $item = $this->ready();
        $body = ['lock_version' => $item->lock_version, 'render_version' => 1, 'accepted' => [], 'privacy_level' => 'PUBLIC_TO_EVERYONE', 'title' => 't', 'caption' => 'c'];
        $url = self::BASE."/contents/{$item->id}/publications";

        $this->asAdmin()->postJson($url, $body)->assertStatus(422);
        $this->asAdmin()->postJson($url, $body + ['consent' => 'true'])->assertStatus(422);
        $this->asAdmin()->postJson($url, $body + ['consent' => false])->assertStatus(422)->assertJsonPath('data.code', 'invalid_options');
        $this->assertSame(0, ContentPublication::count());

        $id = $this->asAdmin()->postJson($url, $body + ['consent' => true])->assertCreated()->json('data.id');
        $this->assertSame('admin:'.$this->admin->id, ContentPublication::find($id)->consent_by);
        $this->asAdmin()->postJson(self::BASE."/publications/{$id}/cancel")->assertOk();
        $this->asAdmin()->postJson(self::BASE."/publications/{$id}/cancel")->assertStatus(422);
    }

    public function test_numbers_are_collected_from_tiktok_only_with_the_scopes(): void
    {
        $item = $this->ready();
        $publication = ContentPublication::create([
            'content_item_id' => $item->id, 'channel_id' => $item->channel_id, 'provider' => 'tiktok', 'status' => 'published',
            'idempotency_key' => 'k1', 'published_at' => now()->subDay(), 'provider_post_id' => '7480000000000000123',
        ]);
        $item->forceFill(['status' => ContentStatus::Published])->save();

        $credential = $this->connectedAccount('user.info.basic,video.publish');
        $this->artisan('content:sync-metrics')->expectsOutputToContain('skipped')->assertExitCode(0);

        $credential->update(['scopes' => 'video.publish,video.list,user.info.stats']);
        ContentChannelMetric::create(['channel_id' => $item->channel_id, 'date' => now()->subDay()->toDateString(), 'followers' => 990]);
        $this->answer('/v2/video/query/', fn () => $this->tiktokOk(['videos' => [['id' => '7480000000000000123', 'view_count' => 500, 'like_count' => 20, 'comment_count' => 3, 'share_count' => 1]]]));
        $this->artisan('content:sync-metrics')->expectsOutputToContain('snapshots: 1, followers: 1000')->assertExitCode(0);
        $this->artisan('content:sync-metrics')->assertExitCode(0);

        $snapshot = ContentMetricSnapshot::sole();
        $this->assertSame([$publication->id, 500, 'api', null], [$snapshot->publication_id, $snapshot->views, $snapshot->source, $snapshot->completion_rate]);
        $this->assertSame(10, ContentChannelMetric::orderByDesc('date')->first()->new_followers);
        $this->assertSame(ContentStatus::Measured, $item->refresh()->status);
        $this->assertSame('{"filters":{"video_ids":["7480000000000000123"]}}', $this->sentTo('/v2/video/query/')[0]->body());
    }

    public function test_the_daily_report_counts_only_real_files_and_confirmed_states(): void
    {
        $this->ready();
        $unrendered = $this->cleanItem();
        $this->travelTo('2026-11-08 16:00:00');

        $this->artisan('content:report', ['--date' => '2026-11-08'])->expectsOutputToContain('created 1/3, downloaded 0/3 (incomplete)')->assertExitCode(0);

        $report = json_decode(Storage::disk('local')->get('content-studio/reports/2026-11-08/report.json'), true);
        $this->assertSame(['originals' => 2, 'downloaded_videos' => 3], $report['delivery']['missing']);
        $this->assertCount(2, $report['items']);
        $ready = $report['items'][0];
        $this->assertSame([null, 'awaiting_review', null], [$ready['publish_at'], $ready['schedule_status'], $ready['platform_post_id']]);
        $this->assertNotEmpty($ready['publish_time_reason']);
        $this->assertSame([], collect($report['items'])->firstWhere('id', 'content-item-'.$unrendered->id)['src']['media_paths']);
        $this->assertNull($report['ai']['estimated_cost_usd']);
        $markdown = Storage::disk('local')->get('content-studio/reports/2026-11-08/report.md');
        $this->assertStringContainsString('Đã tạo 1/3; đã tải 0/3', $markdown);
        $this->assertStringContainsString('còn thiếu', $markdown);
    }
}
