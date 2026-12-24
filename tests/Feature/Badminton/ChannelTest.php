<?php

namespace Tests\Feature\Badminton;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** D07-06 and the private message part of D07-02. */
class ChannelTest extends TestCase
{
    private const URL = '/api/badminton/channel';

    private User $a;

    private User $b;

    private User $c;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'channel_test', 'database.connections.channel_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array']);
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table', '2026_10_31_100000_create_social_profile_tables', '2026_12_25_100000_create_badminton_messages_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        foreach (['a' => 'user', 'b' => 'user', 'c' => 'user', 'admin' => 'admin'] as $key => $role) {
            $this->$key = User::create(['name' => 'Tên '.$key, 'email' => $key.'@example.test', 'password' => 'test-password', 'role' => $role]);
        }
        $this->travelTo('2026-12-25 08:00:00');
        $this->channel('group', $this->a, $this->b);
    }

    private function channel(string $mode, User ...$members): void
    {
        config(['badminton.channel.mode' => $mode, 'badminton.channel.members' => array_map(fn (User $user) => $user->id, $members)]);
    }

    private function asUser(User $user): self
    {
        auth('api')->forgetUser();

        return $this->withToken(auth('api')->login($user));
    }

    private function say(User $user, string $body, ?string $uuid = null): TestResponse
    {
        return $this->asUser($user)->postJson(self::URL.'/messages', ['body' => $body, 'client_message_id' => $uuid ?? (string) Str::uuid()]);
    }

    /** @return string[] */
    private function sees(User $user): array
    {
        return array_column($this->asUser($user)->getJson(self::URL.'/messages')->assertOk()->json('data'), 'body');
    }

    public function test_sign_in_is_required(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->getJson(self::URL.'/messages')->assertUnauthorized();
        $this->getJson(self::URL.'/reports')->assertUnauthorized();
    }

    public function test_d07_06_only_the_group_and_reviewers_have_the_channel(): void
    {
        $this->say($this->a, 'Tin thử')->assertOk()->assertJsonPath('data.user.id', $this->a->id)->assertJsonPath('data.user.name', 'Tên a');
        $this->assertSame(['Tin thử'], $this->sees($this->b));
        $this->assertSame(['Tin thử'], $this->sees($this->admin));
        $this->asUser($this->a)->getJson(self::URL)->assertExactJson($this->envelope(['access' => true, 'reviewer' => false, 'pending' => 0, 'max_length' => 300]));
        $this->asUser($this->c)->getJson(self::URL)->assertOk()->assertJsonPath('data.access', false)->assertJsonPath('data.reviewer', false);
        $this->getJson(self::URL.'/messages')->assertForbidden();
        $this->say($this->c, 'Cho vào với')->assertForbidden();
        $this->asUser($this->c)->postJson(self::URL.'/messages/1/report', ['reason' => 'x'])->assertForbidden();
        $this->assertSame(1, DB::table('badminton_messages')->count());
    }

    public function test_d07_06_off_and_unknown_modes_close_it_for_everybody(): void
    {
        foreach (['off', '', 'on', 'OPEN'] as $mode) {
            $this->channel($mode, $this->a);
            $this->asUser($this->a)->getJson(self::URL)->assertOk()->assertJsonPath('data.access', false);
            $this->getJson(self::URL.'/messages')->assertForbidden();
            $this->asUser($this->admin)->getJson(self::URL.'/messages')->assertForbidden();
            // What was reported before can still be handled.
            $this->getJson(self::URL.'/reports')->assertOk();
        }
    }

    public function test_the_channel_is_off_unless_configured(): void
    {
        $config = require config_path('badminton.php');
        $this->assertSame(['off', []], [$config['channel']['mode'], $config['channel']['members']]);
    }

    public function test_d07_06_a_report_holds_message_author_and_reason_once_per_reporter(): void
    {
        $id = $this->say($this->a, 'Tin đánh dấu thử')->json('data.id');
        $other = $this->say($this->a, 'Tin khác')->json('data.id');
        $this->asUser($this->b)->postJson(self::URL.'/messages/'.$id.'/report', ['reason' => ''])->assertUnprocessable();
        $this->postJson(self::URL.'/messages/'.$id.'/report', ['reason' => 'Spam'])->assertOk();
        $this->postJson(self::URL.'/messages/'.$id.'/report', ['reason' => 'Lần hai'])->assertOk();
        $this->postJson(self::URL.'/messages/'.$other.'/report', ['reason' => 'Chửi bới'])->assertOk();
        $this->postJson(self::URL.'/messages/999/report', ['reason' => 'x'])->assertNotFound();
        $this->assertSame([true, true], array_column($this->getJson(self::URL.'/messages')->json('data'), 'reported'));
        $this->asUser($this->a)->postJson(self::URL.'/messages/'.$id.'/report', ['reason' => 'Của mình'])->assertUnprocessable();

        $queue = $this->asUser($this->admin)->getJson(self::URL.'/reports')->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertSame(['Spam', 'pending', 'Tên b'], [$queue[0]['reason'], $queue[0]['status'], $queue[0]['reporter']['name']]);
        $this->assertSame([$id, 'Tin đánh dấu thử', $this->a->id, 'Tên a'], [$queue[0]['message']['id'], $queue[0]['message']['body'], $queue[0]['message']['user']['id'], $queue[0]['message']['user']['name']]);
        $this->getJson(self::URL)->assertJsonPath('data.reviewer', true)->assertJsonPath('data.pending', 2);
        // Jbam's own admin page lists them with the others.
        $this->getJson('/api/social-reports')->assertOk()->assertJsonPath('data.data.1.subject_type', 'badminton_message')->assertJsonPath('data.data.1.subject_id', $id);
    }

    public function test_d07_06_review_changes_only_that_report(): void
    {
        $id = $this->say($this->a, 'Xấu')->json('data.id');
        $this->say($this->a, 'Tốt');
        $this->asUser($this->b)->postJson(self::URL.'/messages/'.$id.'/report', ['reason' => 'B'])->assertOk();
        $this->channel('open');
        $this->asUser($this->c)->postJson(self::URL.'/messages/'.$id.'/report', ['reason' => 'C'])->assertOk();
        [$first, $second] = DB::table('reports')->orderBy('id')->pluck('id')->all();

        foreach ([$this->a, $this->c] as $member) {
            $this->asUser($member)->getJson(self::URL.'/reports')->assertForbidden();
            $this->patchJson(self::URL.'/reports/'.$first, ['status' => 'reviewed', 'hide' => true])->assertForbidden();
        }
        $this->asUser($this->admin)->patchJson(self::URL.'/reports/'.$first, ['status' => 'done'])->assertUnprocessable();
        $this->patchJson(self::URL.'/reports/'.$first, ['status' => 'dismissed'])->assertOk();
        $this->assertSame(['dismissed', 'pending'], DB::table('reports')->orderBy('id')->pluck('status')->all());
        $this->assertSame(['Xấu', 'Tốt'], $this->sees($this->b));

        $this->asUser($this->admin)->patchJson(self::URL.'/reports/'.$second, ['status' => 'reviewed', 'hide' => true])->assertOk();
        $this->assertSame(['dismissed', 'reviewed'], DB::table('reports')->orderBy('id')->pluck('status')->all());
        foreach ([$this->a, $this->b, $this->c, $this->admin] as $member) {
            $this->assertSame(['Tốt'], $this->sees($member));
        }
        $this->assertSame($this->admin->id, DB::table('badminton_messages')->where('id', $id)->value('hidden_by'));
        $this->asUser($this->admin)->getJson(self::URL.'/reports')->assertJsonCount(0, 'data');
        $this->patchJson(self::URL.'/reports/999', ['status' => 'reviewed'])->assertNotFound();
        // Reports about other things are not this queue's.
        $foreign = DB::table('reports')->insertGetId(['user_id' => $this->a->id, 'subject_type' => 'user', 'subject_id' => $this->b->id, 'reason' => 'x']);
        $this->patchJson(self::URL.'/reports/'.$foreign, ['status' => 'reviewed', 'hide' => true])->assertNotFound();
    }

    public function test_d07_06_open_to_everybody_each_message_once(): void
    {
        $this->channel('open');
        $uuid = (string) Str::uuid();
        $id = $this->say($this->c, 'Chào cả nhà', $uuid)->assertOk()->json('data.id');
        $this->say($this->c, 'Chào cả nhà', $uuid)->assertOk()->assertJsonPath('data.id', $id);
        foreach ([$this->a, $this->b, $this->c] as $member) {
            $this->assertSame(['Chào cả nhà'], $this->sees($member));
        }
        $this->asUser($this->c)->getJson(self::URL)->assertJsonPath('data.access', true)->assertJsonPath('data.reviewer', false);
        $this->getJson(self::URL.'/reports')->assertForbidden();
    }

    public function test_d07_05_three_messages_in_ten_seconds_per_sender(): void
    {
        foreach (['1', '2', '3'] as $n) {
            $this->say($this->a, $n)->assertOk();
        }
        $uuid = (string) Str::uuid();
        $refused = $this->say($this->a, '4', $uuid)->assertStatus(429);
        $this->assertGreaterThan(8, (int) $refused->headers->get('Retry-After'));
        $this->say($this->b, 'B')->assertOk();
        $this->travel(9)->seconds();
        $this->say($this->a, '4', $uuid)->assertStatus(429);
        $this->travel(2)->seconds();
        $this->say($this->a, '5')->assertOk();
        $this->assertSame(['1', '2', '3', 'B', '5'], $this->sees($this->b));
    }

    public function test_text_is_checked_and_cleaned(): void
    {
        $this->say($this->a, "  Đánh\u{0000}\u{202E}hay\n\tlắm  ")->assertOk()->assertJsonPath('data.body', 'Đánh hay lắm');
        $this->say($this->a, "\u{200B}\u{2060}\n")->assertUnprocessable();
        $this->say($this->a, str_repeat('ư', 301))->assertUnprocessable();
        $this->say($this->a, str_repeat('ư', 300))->assertOk();
        $this->postJson(self::URL.'/messages', ['body' => ['x'], 'client_message_id' => (string) Str::uuid()])->assertUnprocessable();
        $this->postJson(self::URL.'/messages', ['body' => 'x', 'client_message_id' => '1'])->assertUnprocessable();
    }

    public function test_blocked_members_do_not_see_each_other(): void
    {
        $this->say($this->a, 'Của A');
        $theirs = $this->say($this->b, 'Của B')->json('data.id');
        $this->asUser($this->b)->postJson('/api/profiles/'.$this->a->id.'/relationship', ['action' => 'block'])->assertOk();
        $this->assertSame(['Của B'], $this->sees($this->b));
        $this->assertSame(['Của A'], $this->sees($this->a));
        $this->asUser($this->a)->postJson(self::URL.'/messages/'.$theirs.'/report', ['reason' => 'x'])->assertNotFound();
        $this->assertSame(['Của A', 'Của B'], $this->sees($this->admin));
    }

    public function test_only_the_newest_messages_are_listed_oldest_first(): void
    {
        config(['badminton.channel.page' => 2]);
        foreach (['1', '2', '3'] as $n) {
            $this->say($this->a, $n);
        }
        $this->assertSame(['2', '3'], $this->sees($this->b));
    }

    public function test_d07_02_a_blocked_sender_causes_no_unread_notice(): void
    {
        $conversation = $this->asUser($this->a)->postJson('/api/conversations', ['user_id' => $this->b->id])->json('data.id');
        $send = fn () => $this->asUser($this->a)->postJson('/api/conversations/'.$conversation.'/messages', ['body' => 'Chào', 'client_message_id' => (string) Str::uuid()]);
        $send()->assertOk();
        $this->asUser($this->b)->getJson('/api/me/social-counts')->assertJsonPath('data.messages', 1);
        $this->postJson('/api/profiles/'.$this->a->id.'/relationship', ['action' => 'block'])->assertOk();
        $before = DB::table('social_outbox')->count();
        $send()->assertForbidden();
        $this->assertSame([1, $before], [DB::table('messages')->count(), DB::table('social_outbox')->count()]);
        $this->asUser($this->b)->getJson('/api/me/social-counts')->assertJsonPath('data.messages', 0);
        $this->getJson('/api/conversations')->assertJsonPath('data.data.0.blocked', true)->assertJsonPath('data.data.0.blocked_by_me', true)->assertJsonPath('data.data.0.unread', 0);
        $this->asUser($this->a)->getJson('/api/conversations')->assertJsonPath('data.data.0.blocked', true)->assertJsonPath('data.data.0.blocked_by_me', false);
        $this->asUser($this->b);
        $this->postJson('/api/profiles/'.$this->a->id.'/relationship', ['action' => 'unblock'])->assertOk();
        $this->getJson('/api/me/social-counts')->assertJsonPath('data.messages', 1);
    }

    private function envelope(array $data): array
    {
        return ['success' => true, 'message' => __('messages.ok'), 'data' => $data, 'meta' => null, 'errors' => null];
    }
}
