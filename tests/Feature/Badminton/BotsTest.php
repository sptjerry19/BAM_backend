<?php

namespace Tests\Feature\Badminton;

use App\Models\Member;
use App\Models\User;
use App\Services\Badminton\GameProfile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** D09-09: accounts for the match server, which nobody can use or tell from others. */
class BotsTest extends TestCase
{
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'bots_test', 'database.connections.bots_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array']);
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table', '2026_12_06_100000_add_auth_version_to_users_table', '2024_01_01_000002_create_products_table', '2024_01_01_000007_create_member_equipments_table', '2026_10_31_100000_create_social_profile_tables', '2026_12_25_000000_create_badminton_profiles_table', '2026_12_25_010000_add_player_fields_to_badminton_profiles_table', '2026_12_27_000000_create_badminton_bots_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        // The member has one of the nicknames, written without accents.
        $this->member = $this->person('meo luoi', 'a@example.test');
    }

    private function person(string $name, string $email): User
    {
        $member = Member::create(['name' => $name, 'email' => $email, 'phone' => '0900000000', 'join_date' => '2026-12-25']);

        return User::create(['name' => $name, 'email' => $email, 'password' => 'test-password', 'role' => 'user', 'member_id' => $member->id]);
    }

    /** @return list<array{id: int, name: string, character: string, level: int}> */
    private function seed60(string $options = ''): array
    {
        $this->assertSame(0, Artisan::call('badminton:bots '.$options));

        return json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_d09_09_running_twice_leaves_sixty_accounts_six_for_each_level_and_no_new_shop_member(): void
    {
        $first = $this->seed60();
        $this->assertSame($first, $this->seed60());
        $this->assertCount(60, $first);
        $this->assertSame(array_fill(1, 10, 6), collect($first)->countBy('level')->sortKeys()->all());
        $this->assertSame(61, User::count());
        $this->assertSame(1, Member::count());
        $names = User::pluck('name')->map(fn ($name) => Str::lower(Str::ascii($name)));
        $this->assertCount(61, $names->unique());
        foreach ($first as $bot) {
            $this->assertSame(['id', 'name', 'character', 'level'], array_keys($bot));
            $this->assertContains($bot['character'], config('badminton.avatars'));
            $this->assertLessThanOrEqual(24, mb_strlen($bot['name']));
        }
        $this->assertSame(0, DB::table('badminton_profiles')->whereNotBetween('xp', config('badminton_bots.xp'))->count());
        $this->assertGreaterThan(5, DB::table('badminton_profiles')->distinct()->count('xp'));
        $this->assertSame(0, User::where('id', '!=', $this->member->id)->where(fn ($q) => $q->where('email', 'not like', '%.invalid')->orWhere('role', '!=', 'user')->orWhereNotNull('member_id'))->count());
    }

    public function test_only_missing_accounts_are_added_and_more_can_be_asked_for(): void
    {
        $this->seed60();
        User::whereIn('id', DB::table('badminton_bots')->where('level', 3)->limit(2)->pluck('user_id'))->delete();
        $this->assertSame(array_fill(1, 10, 6), collect($this->seed60())->countBy('level')->sortKeys()->all());
        $this->assertCount(70, $this->seed60('--count=70'));
        // Fewer never deletes anybody: they have played matches.
        $this->assertCount(70, $this->seed60('--count=10'));
    }

    public function test_without_enough_names_or_with_a_wrong_count_nothing_is_changed(): void
    {
        $this->artisan('badminton:bots', ['--count' => '500'])->assertFailed();
        $this->artisan('badminton:bots', ['--count' => '0'])->assertFailed();
        $this->artisan('badminton:bots', ['--count' => 'x'])->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_the_list_goes_into_a_file(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'bots');
        try {
            $this->artisan('badminton:bots', ['--out' => $file])->assertSuccessful();
            $this->assertCount(60, json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR));
        } finally {
            unlink($file);
        }
    }

    public function test_d09_09_nobody_can_sign_in_as_a_bot_and_members_cannot_tell_it_from_others(): void
    {
        [$bot] = $this->seed60();
        $email = User::find($bot['id'])->email;
        foreach (['', 'password', $bot['name'], $email] as $password) {
            $this->assertNotSame(200, $this->postJson('/api/auth/login', ['email' => $email, 'password' => $password])->status());
        }
        $other = $this->person('Chi', 'c@example.test');
        app(GameProfile::class)->of($other->id);
        DB::table('badminton_profiles')->where('user_id', $other->id)->update(['avatar' => 'kai']);
        $this->withToken(auth('api')->login($this->member));
        [$card, $human] = array_map(fn ($id) => $this->getJson("/api/badminton/players/$id")->assertOk()->json('data'), [$bot['id'], $other->id]);
        $this->assertSame(array_keys($human), array_keys($card));
        $this->assertSame(['id' => $bot['id'], 'name' => $bot['name'], 'level' => $card['level'], 'character' => $bot['character']] + $human, ['id' => $card['id'], 'name' => $card['name'], 'level' => $card['level'], 'character' => $card['character']] + $card);
        $this->assertGreaterThanOrEqual(1, $card['level']);
        $this->assertLessThanOrEqual(5, $card['level']);
        $found = $this->getJson('/api/badminton/people/search?search='.urlencode($bot['name']))->assertOk();
        $this->assertContains($bot['id'], array_column($found->json('data.data'), 'id'));
        $profile = $this->getJson("/api/profiles/{$bot['id']}")->assertOk();
        foreach ([$found, $profile] as $answer) {
            $this->assertStringNotContainsStringIgnoringCase('bot', $answer->content());
            $this->assertStringNotContainsString('.invalid', $answer->content());
        }
    }
}
