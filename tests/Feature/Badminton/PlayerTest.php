<?php

namespace Tests\Feature\Badminton;

use App\Models\Member;
use App\Models\User;
use App\Services\Badminton\GameProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Game profile, finding friends, blocking and presence. Two requests at the same moment need MySQL and are checked in the game repository (evidence D02). */
class PlayerTest extends TestCase
{
    private User $a;

    private User $b;

    private User $c;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'player_test', 'database.connections.player_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array']);
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table', '2024_01_01_000002_create_products_table', '2024_01_01_000007_create_member_equipments_table', '2026_10_31_100000_create_social_profile_tables', '2026_12_25_000000_create_badminton_profiles_table', '2026_12_25_010000_add_player_fields_to_badminton_profiles_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        foreach (['a' => 'An', 'b' => 'Binh', 'c' => 'Chi'] as $key => $name) {
            $member = Member::create(['name' => $name, 'email' => $key.'@example.test', 'phone' => '0900000000', 'join_date' => '2026-12-25', 'avatar' => 'https://example.test/'.$key.'.png']);
            $this->$key = User::create(['name' => $name, 'email' => $member->email, 'password' => 'test-password', 'role' => 'user', 'member_id' => $member->id]);
        }
        $this->freezeSecond();
    }

    private function asUser(User $user): self
    {
        auth('api')->forgetUser();

        return $this->withToken(auth('api')->login($user));
    }

    private function relate(User $from, User $to, string $action): TestResponse
    {
        return $this->asUser($from)->postJson("/api/profiles/{$to->id}/relationship", ['action' => $action]);
    }

    private function befriend(User $a, User $b): void
    {
        $this->relate($a, $b, 'request')->assertOk();
        $this->relate($b, $a, 'accept')->assertOk();
    }

    /** @return list<int> */
    private function ids(User $viewer, string $list, string $search = ''): array
    {
        return array_column($this->asUser($viewer)->getJson("/api/badminton/people/$list?search=".urlencode($search))->assertOk()->json('data.data'), 'id');
    }

    private function online(User $viewer, User $friend): ?bool
    {
        return collect($this->asUser($viewer)->getJson('/api/badminton/people/friends')->assertOk()->json('data.data'))->firstWhere('id', $friend->id)['online'] ?? null;
    }

    private function code(User $user): string
    {
        return app(GameProfile::class)->of($user->id)->friend_code;
    }

    public function test_sign_in_is_required(): void
    {
        $this->getJson("/api/badminton/players/{$this->a->id}")->assertUnauthorized();
        $this->putJson("/api/badminton/players/{$this->a->id}", ['avatar' => 'kai'])->assertUnauthorized();
        $this->getJson('/api/badminton/people/friends')->assertUnauthorized();
        $this->putJson('/api/badminton/presence')->assertUnauthorized();
    }

    public function test_d02_01_a_profile_saved_in_one_session_is_read_in_another(): void
    {
        $url = "/api/badminton/players/{$this->a->id}";
        app(GameProfile::class)->of($this->a->id);
        DB::table('badminton_profiles')->where('user_id', $this->a->id)->update(['xp' => 6 * config('badminton.xp_per_level')]);
        $this->asUser($this->a)->getJson($url)->assertOk()->assertJsonPath('data.username', null)->assertJsonPath('data.character', null)->assertJsonPath('data.hide_presence', false);
        $this->putJson($url, ['username' => 'LacViet07', 'avatar' => 'kai', 'hide_presence' => true])->assertOk()->assertJsonPath('data.username', 'LacViet07');

        $this->asUser($this->a)->getJson($url)->assertOk()
            ->assertJsonPath('data.username', 'LacViet07')->assertJsonPath('data.character', 'kai')->assertJsonPath('data.level', 7)
            ->assertJsonPath('data.hide_presence', true)->assertJsonPath('data.friend_code', $this->code($this->a))
            // The picture used on Jbam's own pages is left alone.
            ->assertJsonPath('data.avatar', 'https://example.test/a.png');
        $this->putJson($url, ['avatar' => 'mai'])->assertOk()->assertJsonPath('data.username', 'LacViet07')->assertJsonPath('data.hide_presence', true);
    }

    public function test_d02_02_a_taken_name_is_refused_and_the_owner_keeps_it(): void
    {
        $this->asUser($this->a)->putJson("/api/badminton/players/{$this->a->id}", ['username' => 'JerryQ123'])->assertOk();
        $this->asUser($this->b)->putJson("/api/badminton/players/{$this->b->id}", ['username' => 'JerryQ123', 'avatar' => 'mai'])
            ->assertStatus(409)->assertJsonPath('message', __('messages.badminton.name_taken'));
        $this->getJson("/api/badminton/players/{$this->b->id}")->assertJsonPath('data.username', null)->assertJsonPath('data.character', null);
        $this->putJson("/api/badminton/players/{$this->b->id}", ['username' => 'JerryQ124'])->assertOk();
        $this->assertSame([$this->a->id], $this->ids($this->c, 'search', 'JerryQ123'));
        $this->assertSame([$this->b->id], $this->ids($this->c, 'search', 'JerryQ124'));
        // Keeping one's own name is not a conflict.
        $this->asUser($this->a)->putJson("/api/badminton/players/{$this->a->id}", ['username' => 'JerryQ123'])->assertOk();
    }

    public function test_names_and_pictures_are_checked(): void
    {
        $url = "/api/badminton/players/{$this->a->id}";
        foreach ([['username' => 'ab'], ['username' => str_repeat('x', 21)], ['username' => 'Lac Viet'], ['username' => ''], ['avatar' => 'naruto'], ['hide_presence' => 'maybe']] as $bad) {
            $this->asUser($this->a)->putJson($url, $bad)->assertUnprocessable()->assertJsonValidationErrors(array_keys($bad), 'errors');
        }
    }

    public function test_d08_02_another_session_reads_no_private_part_and_changes_nothing(): void
    {
        $url = "/api/badminton/players/{$this->b->id}";
        $this->asUser($this->b)->patchJson('/api/me/privacy', ['about' => 'only_me', 'friends' => 'only_me', 'equipment' => 'only_me'])->assertOk();
        $this->putJson($url, ['username' => 'Binh_Kin', 'avatar' => 'mai', 'hide_presence' => true])->assertOk();

        $this->asUser($this->a)->putJson($url, ['avatar' => 'bona', 'username' => 'Hacked', 'hide_presence' => false])->assertForbidden();
        $seen = $this->getJson($url)->assertOk()->json('data');
        $this->assertSame([], array_intersect(['friend_code', 'xp', 'hide_presence', 'email', 'phone', 'last_seen_at'], array_keys($seen)));
        $this->assertNull($seen['username']);
        $this->assertNull($seen['online']);
        $this->getJson("/api/profiles/{$this->b->id}")->assertOk()->assertJsonMissingPath('data.email')->assertJsonMissingPath('data.phone')->assertJsonMissingPath('data.username')->assertJsonMissingPath('data.privacy');
        $this->getJson("/api/profiles/{$this->b->id}/people/friends")->assertForbidden();
        // Naming the other member in the body does not reach them either.
        $this->putJson("/api/badminton/players/{$this->a->id}", ['user_id' => $this->b->id, 'id' => $this->b->id, 'avatar' => 'jerry'])->assertOk();

        $this->asUser($this->b)->putJson($url, ['avatar' => 'kai'])->assertOk();
        $this->getJson($url)->assertJsonPath('data.character', 'kai')->assertJsonPath('data.username', 'Binh_Kin')->assertJsonPath('data.hide_presence', true);
    }

    public function test_d04_01_name_and_code_find_the_same_member_and_cancel_or_reject_leaves_nothing(): void
    {
        $code = $this->code($this->b);
        $this->assertSame([$this->b->id], $this->ids($this->a, 'search', 'binh'));
        foreach ([$code, strtolower($code), substr($code, 0, 4).'-'.substr($code, 4), ' '.substr($code, 0, 4).' '.substr($code, 4)] as $typed) {
            $this->assertSame([$this->b->id], $this->ids($this->a, 'search', $typed));
        }
        // Part of a code finds nobody, and a result never shows the code.
        $this->assertSame([], $this->ids($this->a, 'search', substr($code, 0, 7)));
        $this->assertStringNotContainsString($code, $this->getJson('/api/badminton/people/search?search='.$code)->getContent());

        foreach (['cancel' => [$this->a, $this->b], 'reject' => [$this->b, $this->a]] as $action => [$by, $other]) {
            $this->relate($this->a, $this->b, 'request')->assertOk();
            $this->assertSame([[$this->b->id], [], [], [$this->a->id]], [$this->ids($this->a, 'sent'), $this->ids($this->a, 'received'), $this->ids($this->b, 'sent'), $this->ids($this->b, 'received')]);
            $this->assertSame(['sent', 'received'], [$this->relation($this->a, $this->b), $this->relation($this->b, $this->a)]);
            $this->relate($by, $other, $action)->assertOk();
            foreach ([$this->a, $this->b] as $user) {
                foreach (['sent', 'received', 'friends'] as $list) {
                    $this->assertSame([], $this->ids($user, $list));
                }
            }
            $this->assertSame(0, DB::table('friendships')->count());
        }
    }

    private function relation(User $viewer, User $target): string
    {
        return $this->asUser($viewer)->getJson("/api/badminton/players/{$target->id}")->assertOk()->json('data.relation');
    }

    public function test_d04_01_one_friendship_each_and_presence_follows_reports_silence_and_sign_out(): void
    {
        $this->befriend($this->b, $this->a);
        $this->assertSame([[$this->b->id], [$this->a->id], 1], [$this->ids($this->a, 'friends'), $this->ids($this->b, 'friends'), DB::table('friendships')->count()]);
        $this->assertFalse($this->online($this->a, $this->b));

        $this->asUser($this->b)->putJson('/api/badminton/presence')->assertOk()->assertJsonPath('data.beat_seconds', config('badminton.presence.beat_seconds'));
        $this->assertTrue($this->online($this->a, $this->b));
        $this->travel(config('badminton.presence.online_seconds'))->seconds();
        $this->assertTrue($this->online($this->a, $this->b));
        $this->travel(1)->seconds();
        $this->assertFalse($this->online($this->a, $this->b));

        $this->asUser($this->b)->putJson('/api/badminton/presence')->assertOk();
        $this->assertTrue($this->online($this->a, $this->b));
        $this->asUser($this->b)->postJson('/api/logout')->assertOk();
        $this->assertFalse($this->online($this->a, $this->b));
    }

    public function test_presence_is_for_friends_only_and_hiding_looks_like_offline(): void
    {
        $this->befriend($this->a, $this->b);
        $this->asUser($this->b)->putJson('/api/badminton/presence')->assertOk();
        $this->assertNull($this->asUser($this->c)->getJson("/api/badminton/players/{$this->b->id}")->assertOk()->json('data.online'));
        $this->putJson("/api/badminton/players/{$this->c->id}", ['hide_presence' => true])->assertOk();
        $this->asUser($this->b)->putJson("/api/badminton/players/{$this->b->id}", ['hide_presence' => true])->assertOk();
        $this->putJson('/api/badminton/presence')->assertOk();
        $hidden = $this->asUser($this->a)->getJson("/api/badminton/players/{$this->b->id}")->assertOk()->json('data');
        $this->assertFalse($hidden['online']);
        $this->assertFalse($this->online($this->a, $this->b));
        $this->travel(1)->hours();
        // Same answer as for a member who really left.
        $this->assertSame($hidden, $this->asUser($this->a)->getJson("/api/badminton/players/{$this->b->id}")->json('data'));
    }

    public function test_online_friends_come_first(): void
    {
        $this->befriend($this->a, $this->b);
        $this->befriend($this->a, $this->c);
        $this->assertSame([$this->b->id, $this->c->id], $this->ids($this->a, 'friends'));
        $this->asUser($this->c)->putJson('/api/badminton/presence')->assertOk();
        $this->assertSame([$this->c->id, $this->b->id], $this->ids($this->a, 'friends'));
        $this->assertSame([$this->b->id], $this->ids($this->a, 'friends', 'binh'));
    }

    public function test_d04_01_a_blocked_member_cannot_find_or_befriend_the_blocker_and_is_not_told(): void
    {
        $this->befriend($this->b, $this->a);
        $code = $this->code($this->a);
        $this->relate($this->a, $this->b, 'unfriend')->assertOk();
        $this->assertSame([[], []], [$this->ids($this->a, 'friends'), $this->ids($this->b, 'friends')]);
        $this->relate($this->a, $this->b, 'block')->assertOk()->assertJsonPath('data.blocked_by_me', true);

        // The same answers as for a member who does not exist.
        $this->relate($this->b, $this->a, 'request')->assertNotFound();
        $this->getJson("/api/badminton/players/{$this->a->id}")->assertNotFound();
        $this->assertSame([[], [], []], [$this->ids($this->b, 'search', 'An'), $this->ids($this->b, 'search', $code), $this->ids($this->b, 'blocked')]);
        $this->assertSame([0, 0], [DB::table('friendships')->count(), DB::table('social_notifications')->count()]);
        $this->assertSame([[], []], [$this->ids($this->a, 'received'), $this->ids($this->a, 'search', 'Binh')]);

        $this->assertSame([$this->b->id], $this->ids($this->a, 'blocked'));
        $this->assertSame('blocked', $this->getJson('/api/badminton/people/blocked')->json('data.data.0.relation'));
        // The blocker is told why, because they made the block.
        $this->relate($this->a, $this->b, 'request')->assertForbidden();
        $this->relate($this->a, $this->b, 'unblock')->assertOk();
        $this->assertSame([$this->b->id], $this->ids($this->a, 'search', 'Binh'));
        $this->relate($this->b, $this->a, 'request')->assertOk();
    }

    public function test_search_takes_signs_literally_and_puts_the_exact_name_first(): void
    {
        foreach (['b' => 'Lan_Anh99', 'c' => 'Lan_Anh'] as $key => $name) {
            $this->asUser($this->$key)->putJson("/api/badminton/players/{$this->$key->id}", ['username' => $name])->assertOk();
        }
        $this->assertSame([$this->c->id, $this->b->id], $this->ids($this->a, 'search', 'Lan_Anh'));
        $this->assertSame([[], [], []], [$this->ids($this->a, 'search', '%'), $this->ids($this->a, 'search', 'B_nh'), $this->ids($this->a, 'search', '')]);
        $this->c->member->update(['status' => 'inactive']);
        $this->assertSame([$this->b->id], $this->ids($this->a, 'search', 'Lan_Anh'));
    }
}
