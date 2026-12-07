<?php

namespace Tests\Feature\ContentStudio;

use App\Enums\ContentStudio\RightsStatus;
use App\Jobs\ContentStudio\DownloadSourceVideo;
use App\Models\ContentStudio\ContentAsset;
use App\Models\ContentStudio\ContentEvent;
use App\Models\ContentStudio\ContentPipelineRun;
use App\Models\ContentStudio\ContentSource;
use App\Models\User;
use App\Services\ContentStudio\Rights\RightsException;
use App\Services\ContentStudio\Rights\RightsGate;
use App\Services\ContentStudio\Sources\SafeHttpFetcher;
use App\Services\ContentStudio\Video\SourceLibrary;
use App\Services\ContentStudio\Video\VideoException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesContentItems;
use Tests\Concerns\MakesVideoSources;
use Tests\Concerns\UsesContentStudioDatabase;
use Tests\TestCase;

class SourceLibraryTest extends TestCase
{
    use MakesContentItems;
    use MakesVideoSources;
    use UsesContentStudioDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakeStorage();
        $this->useVideoTools();
        $this->app->instance(SafeHttpFetcher::class, new SafeHttpFetcher(fn () => ['93.184.216.34']));
    }

    private function library(): SourceLibrary
    {
        return app(SourceLibrary::class);
    }

    private function refused(callable $work): string
    {
        try {
            $work();
        } catch (VideoException $e) {
            return $e->reasonCode;
        }
        $this->fail('nothing was refused');
    }

    public function test_a_file_is_stored_with_checksum_and_provenance_and_grants_no_right(): void
    {
        $source = $this->library()->register('https://www.tiktok.com/@someone/video/1', 'someone', 'Rally', 'original words');
        $file = $this->videoFile();

        $asset = $this->library()->ingest($source, $file, 'sent by the creator');

        $this->assertSame(hash_file('sha256', $file), $asset->checksum_sha256);
        $this->assertSame([640, 360, 'reup_source'], [$asset->width, $asset->height, $asset->kind]);
        Storage::disk('local')->assertExists($asset->path);
        $source->refresh();
        $this->assertSame(['tiktok', 'downloaded', RightsStatus::RightsUnverified], [$source->platform, $source->download_status, $source->rights_status]);
        $provenance = json_decode(Storage::disk('local')->get($this->library()->directory($source).'/provenance.json'), true);
        $this->assertSame(['https://www.tiktok.com/@someone/video/1', 'sent by the creator', 'rights_unverified', 'original words', $asset->checksum_sha256], [
            $provenance['source_url'], $provenance['download_basis'], $provenance['rights_status'], $provenance['original_caption'], $provenance['sha256'],
        ]);
    }

    public function test_bad_files_and_duplicates_are_refused_without_leaving_a_file(): void
    {
        $a = $this->library()->register('https://creator.example/a');
        $b = $this->library()->register('https://creator.example/b');
        $text = tempnam(sys_get_temp_dir(), 'cs');
        file_put_contents($text, str_repeat('not a video ', 200));

        $this->assertSame('basis_required', $this->refused(fn () => $this->library()->ingest($a, $this->videoFile(), '  ')));
        $this->assertContains($this->refused(fn () => $this->library()->ingest($a, $text, 'x')), ['tool_failed', 'not_a_video']);
        config(['content-studio.reup.max_duration_seconds' => 3]);
        $this->assertSame('too_long', $this->refused(fn () => $this->library()->ingest($a, $this->videoFile(5), 'x')));
        $this->assertSame('download_blocked', $a->refresh()->download_status);
        $this->assertSame(0, ContentAsset::count());

        config(['content-studio.reup.max_duration_seconds' => 600]);
        $file = $this->videoFile(2);
        $this->library()->ingest($a, $file, 'x');
        $this->library()->ingest($a, $file, 'x'); // again: same row
        $this->assertSame('duplicate_file', $this->refused(fn () => $this->library()->ingest($b, $file, 'x')));
        $this->assertSame(1, ContentAsset::count());
        unlink($text);
    }

    public function test_platform_pages_are_never_fetched(): void
    {
        Http::fake();
        foreach (['https://www.tiktok.com/@a/video/1', 'https://v.douyin.com/x', 'https://youtu.be/abc', 'https://www.bilibili.com/video/BV1'] as $url) {
            $source = $this->library()->register($url);

            $this->assertSame('platform_page', $this->refused(fn () => $this->library()->download($source)));
            $this->assertSame('download_blocked', $source->refresh()->download_status);
        }
        Http::assertNothingSent();
        $this->assertSame(0, ContentAsset::count());
        $this->assertSame(4, ContentEvent::where('action', 'source.download_blocked')->count());
    }

    public function test_a_direct_video_link_is_downloaded_and_a_web_page_is_not(): void
    {
        Http::swap(new Factory);
        Http::fake([
            'https://files.example/clip.mp4' => Http::response(file_get_contents($this->videoFile(2)), 200, ['Content-Type' => 'video/mp4']),
            'https://files.example/page' => Http::response('<html>watch here</html>', 200, ['Content-Type' => 'text/html']),
        ]);

        $good = $this->library()->register('https://files.example/clip.mp4');
        $asset = $this->library()->download($good);
        $this->assertSame('public_direct_url', $good->refresh()->download_basis);
        Storage::disk('local')->assertExists($asset->path);

        $page = $this->library()->register('https://files.example/page');
        $this->assertSame('content_type', $this->refused(fn () => $this->library()->download($page)));
        $this->assertSame(1, ContentAsset::count());
    }

    public function test_only_https_sources_are_recorded_and_registration_is_idempotent(): void
    {
        $this->assertSame('invalid_url', $this->refused(fn () => $this->library()->register('http://creator.example/a')));
        $this->assertSame('invalid_url', $this->refused(fn () => $this->library()->register('file:///etc/passwd')));

        $first = $this->library()->register('https://creator.example/a');
        $this->assertSame($first->id, $this->library()->register('https://creator.example/a ')->id);
        $this->assertSame(1, ContentSource::count());
    }

    public function test_the_download_command_queues_pending_sources_once(): void
    {
        $this->library()->register('https://www.tiktok.com/@a/video/1');
        $this->library()->register('https://www.tiktok.com/@a/video/2');

        $this->artisan('content:discover-videos', ['--limit' => 1])->expectsOutputToContain('queued: 1')->assertExitCode(0);
        $this->artisan('content:discover-videos')->expectsOutputToContain('queued: 1')->assertExitCode(0);
        $this->artisan('content:discover-videos')->expectsOutputToContain('queued: 0')->assertExitCode(0);

        $this->assertSame(['download_blocked'], ContentSource::pluck('download_status')->unique()->values()->all());
        $this->assertSame(2, ContentPipelineRun::where('pipeline', 'reup')->where('status', 'succeeded')->count());
    }

    public function test_a_download_that_runs_out_of_tries_is_marked_failed(): void
    {
        $queued = $this->library()->register('https://files.example/a.mp4');
        $queued->update(['download_status' => 'queued']);

        (new DownloadSourceVideo('00000000-0000-0000-0000-000000000000', $queued->id))->failed(null);

        $this->assertSame('download_failed', $queued->refresh()->download_status);
    }

    public function test_old_files_without_rights_are_pruned_but_remembered(): void
    {
        $unused = $this->storedSource(licensed: false);
        $licensed = $this->storedSource();
        $path = $this->library()->asset($unused)->path;
        $this->assertSame([], $this->library()->prune(), 'still inside retention');

        $this->travel(31)->days();
        $this->assertSame([$unused->id], $this->library()->prune(dryRun: true));
        Storage::disk('local')->assertExists($path);
        $this->assertSame([$unused->id], $this->library()->prune());

        Storage::disk('local')->assertMissing($path);
        Storage::disk('local')->assertExists($this->library()->directory($unused).'/provenance.json');
        $this->assertSame('pruned', $unused->refresh()->download_status);
        $this->assertNotNull($this->library()->asset($licensed));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function weakEvidence(): array
    {
        return [
            'nobody' => [['granted_by' => ' '], 'granted_by'],
            'no proof' => [['evidence' => ''], 'evidence'],
            'other platform' => [['platforms' => ['youtube']], 'tiktok'],
            'no editing' => [['allow_edit' => false], 'editing'],
            'no commercial use' => [['allow_commercial' => false], 'commercial'],
            'expired' => [['expires_at' => '2020-01-01'], 'expired'],
        ];
    }

    #[DataProvider('weakEvidence')]
    public function test_a_publishable_status_needs_evidence_that_covers_the_use(array $change, string $problem): void
    {
        $source = $this->library()->register('https://creator.example/a');

        try {
            app(RightsGate::class)->change($source, RightsStatus::PermissionGranted, $this->evidence($change), 'admin:1');
            $this->fail('accepted');
        } catch (RightsException $e) {
            $this->assertStringContainsString($problem, $e->getMessage());
        }
        $this->assertSame(RightsStatus::RightsUnverified, $source->refresh()->rights_status);
    }

    public function test_the_admin_api_records_sources_and_changes_rights_with_an_audit(): void
    {
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        $admin = User::create(['name' => 'Admin', 'email' => 'a@example.test', 'password' => 'test-password', 'role' => 'admin']);
        $base = '/api/admin/content-studio/sources';
        $this->postJson($base, ['url' => 'https://creator.example/a'])->assertUnauthorized();
        $this->patchJson("{$base}/1/rights", [])->assertUnauthorized();
        $this->withToken(auth('api')->login($admin));

        $id = $this->postJson($base, ['url' => 'https://creator.example/a', 'creator' => 'A'])->assertCreated()
            ->assertJsonPath('data.publishable', false)->json('data.id');
        $this->postJson($base, ['url' => 'ftp://x'])->assertStatus(422);

        $this->patchJson("{$base}/{$id}/rights", ['rights_status' => 'licensed'])->assertStatus(422);
        $this->patchJson("{$base}/{$id}/rights", ['rights_status' => 'licensed', 'evidence' => $this->evidence(['allow_edit' => 'yes'])])->assertStatus(422);
        $this->patchJson("{$base}/{$id}/rights", ['rights_status' => 'licensed', 'evidence' => $this->evidence()])
            ->assertOk()->assertJsonPath('data.publishable', true)->assertJsonPath('data.license_evidence_json.verified_by', 'admin:'.$admin->id);

        $event = ContentEvent::where('action', 'source.rights_changed')->sole();
        $this->assertSame(['admin:'.$admin->id, 'rights_unverified', 'licensed'], [$event->actor, $event->payload_redacted['from'], $event->payload_redacted['to']]);
    }
}
