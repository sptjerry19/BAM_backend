<?php

namespace Tests\Feature\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentEvent;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPipelineRun;
use App\Models\ContentStudio\ContentPublication;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\MakesVideoSources;
use Illuminate\Support\Str;
use Tests\Concerns\MakesContentItems;
use Tests\Concerns\UsesContentStudioDatabase;
use Tests\TestCase;

class WebDraftTest extends TestCase
{
    use MakesContentItems, MakesVideoSources, UsesContentStudioDatabase;

    private const BASE = '/api/admin/content-studio';

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakeStorage();
        config(['content-studio.enabled' => true]);
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
    }

    public function test_create_replays_the_original_run_and_locks_a_request_id_to_its_input(): void
    {
        $this->actAs('admin');
        $data = $this->draft();
        $creation = $this->postJson(self::BASE.'/contents', $data)->assertAccepted()->assertJsonPath('data.replayed', false);
        $id = $creation->json('data.id');
        $run = $creation->json('data.run_id');

        $this->postJson(self::BASE.'/contents', $data)->assertOk()->assertJsonPath('data.run_id', $run)->assertJsonPath('data.replayed', true);
        $this->postJson(self::BASE.'/contents', array_replace($data, ['caption' => 'Fixture changed']))->assertConflict();

        $this->assertSame(1, ContentItem::count());
        $this->assertSame(1, ContentPipelineRun::count());
        $this->getJson(self::BASE."/contents/{$id}/review")->assertOk()
            ->assertJsonPath('data.render.version', 1)
            ->assertJsonPath('data.render.images', [1, 2, 3, 4, 5])
            ->assertJsonPath('data.item.status', 'needs_review')
            ->assertJsonPath('data.qa.verdict', 'ready');
    }

    public function test_edit_requires_a_new_render_and_rejects_stale_edit_and_approval(): void
    {
        $this->actAs('admin');
        $data = $this->draft();
        $id = $this->postJson(self::BASE.'/contents', $data)->assertAccepted()->json('data.id');
        $path = self::BASE."/contents/{$id}";
        $item = ContentItem::findOrFail($id);
        $approval = ['lock_version' => $item->lock_version, 'render_version' => 1, 'accepted' => []];
        $this->postJson($path.'/approve', $approval)->assertOk();

        $edit = [
            'lock_version' => $item->fresh()->lock_version,
            'title' => 'G5 regression test fixture v2',
            'hook' => $data['hook'],
            'caption' => $data['caption'],
            'slides' => $data['slides'],
        ];
        $this->patchJson($path, $edit)->assertAccepted()->assertJsonPath('data.render_version', 2);
        $this->patchJson($path, $edit)->assertConflict();
        $this->postJson($path.'/approve', $approval)->assertConflict();
        $this->getJson($path.'/review')->assertOk()
            ->assertJsonPath('data.item.title', $edit['title'])
            ->assertJsonPath('data.item.status', 'needs_review')
            ->assertJsonPath('data.render.version', 2)
            ->assertJsonPath('data.render.images', [1, 2, 3, 4, 5]);

        $this->assertTrue(ContentEvent::where('action', 'content.web_edited')->exists());
        $newApproval = ['lock_version' => $item->fresh()->lock_version, 'render_version' => 2, 'accepted' => []];
        $this->postJson($path.'/approve', $newApproval)->assertOk();
        $this->assertSame(ContentStatus::Ready, $item->fresh()->status);
        ContentPublication::create([
            'content_item_id' => $id, 'channel_id' => $item->channel_id, 'provider' => 'tiktok',
            'status' => PublicationStatus::Pending, 'idempotency_key' => hash('sha256', 'fixture-only'),
            'scheduled_at' => now()->addHour(), 'consent_by' => 'fixture', 'consent_at' => now(),
        ]);
        $this->patchJson($path, array_replace($edit, ['lock_version' => $item->fresh()->lock_version]))->assertConflict();
    }

    public function test_mock_is_visible_and_refuses_approval(): void
    {
        $this->actAs('admin');
        $id = $this->postJson(self::BASE.'/contents', array_replace($this->draft(), ['mock' => true]))->assertAccepted()->json('data.id');
        $path = self::BASE."/contents/{$id}";
        $item = ContentItem::findOrFail($id);
        $this->getJson($path.'/review')->assertOk()->assertJsonPath('data.item.mock', true)->assertJsonPath('data.actions.approve.available', false);
        $this->postJson($path.'/approve', ['lock_version' => $item->lock_version, 'render_version' => 1, 'accepted' => []])->assertStatus(422)
            ->assertJsonPath('data.code', 'mock_content');

        // Historical rows may already say ready. Publishing must check the mock flag again.
        $item->forceFill(['status' => ContentStatus::Ready])->save();
        $this->postJson($path.'/publications/manual', [
            'url' => 'https://www.tiktok.com/@fixture/video/1234567890123456789',
            'lock_version' => $item->lock_version,
            'render_version' => 1,
        ])->assertUnprocessable()->assertJsonPath('data.code', 'mock_content');
    }

    public function test_only_admin_can_write_settings_and_pause_prevents_new_drafts(): void
    {
        $draft = $this->draft();
        $this->postJson(self::BASE.'/contents', $draft)->assertUnauthorized();
        $this->actAs('user');
        $this->postJson(self::BASE.'/contents', $draft)->assertForbidden();
        $this->patchJson(self::BASE.'/settings', ['defaults' => ['language' => 'en']])->assertForbidden();
        $this->actAs('admin');
        $this->patchJson(self::BASE.'/settings', ['defaults' => ['token' => 'fixture']])->assertUnprocessable();
        $this->patchJson(self::BASE.'/settings', ['defaults' => ['language' => 'en', 'slot' => 'meme']])
            ->assertOk()->assertJsonPath('data.language', 'en');
        $this->assertTrue(ContentEvent::where('action', 'content.settings_updated')->exists());

        $this->postJson(self::BASE.'/automation/pause', ['reason' => 'Fixture'])->assertOk();
        $this->postJson(self::BASE.'/contents', $draft)->assertConflict();
        $this->assertSame(0, ContentItem::count());
        $this->postJson(self::BASE.'/automation/resume')->assertOk();
        $id = $this->postJson(self::BASE.'/contents', $draft)->assertAccepted()->json('data.id');
        $item = ContentItem::findOrFail($id);
        $this->assertSame('en', $item->brief_json['language']);
        $this->assertSame('meme', $item->slot->value);
    }

    public function test_web_video_requires_rights_and_can_render_an_edited_script(): void
    {
        $this->useVideoTools();
        $this->fakeTranscriber();
        $this->fakeVoice();
        $this->actAs('admin');

        $source = $this->postJson(self::BASE.'/sources', ['url' => 'https://fixture.example.test/clip', 'creator' => 'Synthetic source'])
            ->assertCreated()->json('data.id');
        $file = new UploadedFile($this->videoFile(), 'fixture.mp4', 'video/mp4', test: true);
        $this->post(self::BASE."/sources/{$source}/media", ['video' => $file, 'basis' => 'Generated fixture'], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.download_status', 'downloaded');
        $data = ['request_id' => (string) Str::uuid(), 'content_type' => 'video',
            'source_ids' => [$source], 'brief' => 'Synthetic input.', 'mock' => true];
        $this->postJson(self::BASE.'/contents', $data)->assertUnprocessable()->assertJsonPath('data.code', 'blocked_rights');
        $this->patchJson(self::BASE."/sources/{$source}/rights", ['rights_status' => 'licensed', 'evidence' => $this->evidence()])->assertOk();

        $id = $this->postJson(self::BASE.'/contents', $data)->assertAccepted()->json('data.id');
        $path = self::BASE."/contents/{$id}";
        $review = $this->getJson($path.'/review')->assertOk()
            ->assertJsonPath('data.render.video', true)->assertJsonPath('data.item.mock', true);
        $segments = $review->json('data.segments');
        $segments[0]['text'] = 'Nội dung mẫu.';
        $this->patchJson($path, [
            'lock_version' => $review->json('data.item.lock_version'), 'title' => 'Video kiểm thử G5',
            'hook' => 'Mục thử', 'caption' => 'Caption fixture.', 'segments' => $segments,
        ])->assertAccepted()->assertJsonPath('data.render_version', 2);

        $this->getJson($path.'/review')->assertOk()->assertJsonPath('data.render.video', true)
            ->assertJsonPath('data.render.version', 2)->assertJsonPath('data.item.title', 'Video kiểm thử G5')
            ->assertJsonPath('data.segments.0.text', 'Nội dung mẫu.');
        $this->assertSame(1, app(\App\Services\ContentStudio\Contracts\Transcriber::class)->calls);
    }

    private function actAs(string $role): void
    {
        $user = User::create(['name' => 'Fixture', 'email' => $role.'@draft.example.test', 'password' => 'fixture-password', 'role' => $role]);
        auth('api')->forgetUser();
        $this->withToken(auth('api')->login($user));
    }

    private function draft(): array
    {
        return [
            'request_id' => (string) Str::uuid(),
            'content_type' => 'carousel',
            'brief' => 'Synthetic input for the G5 suite.',
            'title' => 'G5 regression test fixture',
            'hook' => 'Synthetic opening line',
            'caption' => 'Synthetic G5 caption for assertions.',
            'hashtags' => ['#caulong', '#kythuat', '#jerrybadminton'],
            'slides' => $this->cleanSlides(),
        ];
    }
}
