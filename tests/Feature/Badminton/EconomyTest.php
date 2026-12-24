<?php

namespace Tests\Feature\Badminton;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** F04 and F05: the member's wallet, shop, outfit, match rewards, quests, letters and events. */
class EconomyTest extends TestCase
{
    private const URL = '/api/badminton/economy';

    private const KEY = 'match-server-test-key';

    private const BASIC = ['racket' => 'racket-a', 'shoes' => 'shoes-a', 'pants' => 'pants-a', 'shirt' => 'shirt-a'];

    private User $a;

    private User $b;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'economy_test', 'database.connections.economy_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
            'cache.default' => 'array', 'badminton.server_key' => self::KEY]);
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table', '2026_12_23_000000_create_game_progress_table',
            '2026_12_25_000000_create_badminton_profiles_table', '2026_12_25_100000_create_badminton_economy_tables'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        foreach (['a', 'b'] as $key) {
            $this->$key = User::create(['name' => $key, 'email' => $key.'@example.test', 'password' => 'test-password', 'role' => 'user']);
        }
        $this->asUser($this->a);
    }

    private function asUser(User $user): self
    {
        auth('api')->forgetUser();

        return $this->withToken(auth('api')->login($user));
    }

    /** Set the server clock. Sessions run out on the way, so somebody signs in again. */
    private function at(string $time, ?User $user = null): self
    {
        $this->travelTo($time);

        return $this->asUser($user ?? $this->a);
    }

    /** Prices and opening coins of a case. */
    private function shop(int $coins, array $prices = []): void
    {
        config(['badminton_economy.opening_coins' => $coins]);
        foreach ($prices as $item => $price) {
            config(["badminton_economy.catalogue.items.$item.price" => $price]);
        }
    }

    private function buy(string $item, int $price, ?string $request = null): TestResponse
    {
        return $this->postJson('/api/badminton/purchases', ['request' => $request ?? (string) Str::uuid(), 'item' => $item, 'price' => $price]);
    }

    private function state(): array
    {
        return $this->getJson(self::URL)->assertOk()->json('data');
    }

    private function ledger(User $user): array
    {
        return DB::table('badminton_ledger')->where('user_id', $user->id)->orderBy('id')->pluck('amount', 'source')->all();
    }

    /** A finished match as the match server records it: A beats B unless changed. */
    private function finished(array $change = []): array
    {
        return $change + ['v' => 1, 'match' => (string) Str::uuid(), 'kind' => 'quick', 'points' => 11, 'court' => 'jerry-outdoor', 'end' => 'score', 'winner' => $this->a->id, 'gone' => null,
            'players' => [['id' => $this->a->id, 'side' => 'near', 'character' => 'kai', 'score' => 11, 'smashKmh' => 155], ['id' => $this->b->id, 'side' => 'far', 'character' => 'mai', 'score' => 7, 'smashKmh' => 141]],
            'longestRally' => 9, 'seconds' => 180, 'startedAt' => now()->subMinutes(3)->toISOString(), 'endedAt' => now()->toISOString()];
    }

    private function report(array $match, ?string $key = self::KEY): TestResponse
    {
        $body = json_encode($match);
        $headers = ['Accept' => 'application/json', 'Content-Type' => 'application/json'] + ($key === null ? [] : ['X-Badminton-Signature' => hash_hmac('sha256', $body, $key)]);

        return $this->call('POST', '/api/badminton/match-reports', [], [], [], $this->transformHeadersToServerVars($headers), $body);
    }

    public function test_sign_in_is_required(): void
    {
        $this->flushHeaders();
        auth('api')->forgetUser();
        foreach ([['GET', 'economy'], ['POST', 'purchases'], ['PUT', 'outfit'], ['POST', 'quests/daily/claim'], ['POST', 'mails/1/claim'], ['POST', 'events/x/join']] as [$method, $path]) {
            $this->json($method, '/api/badminton/'.$path)->assertUnauthorized();
        }
        $this->assertSame(0, DB::table('badminton_wallets')->count());
    }

    public function test_first_visit_opens_the_wallet_once(): void
    {
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.balance', 2450)->assertJsonPath('data.xp', 0)->assertJsonPath('data.level', 1)
            ->assertJsonPath('data.items', [])->assertJsonPath('data.outfit', null)->assertJsonPath('data.catalogue.prices.racket-c', 1200)->assertJsonPath('data.catalogue.prices.trail-a', 900)
            ->assertJsonMissingPath('data.catalogue.prices.racket-a');
        $this->state();
        $this->assertSame(['opening' => 2450], $this->ledger($this->a));
    }

    public function test_items_bought_while_the_shop_was_local_are_taken_over_once_and_charged(): void
    {
        $progress = ['v' => 1, 'purchased' => ['trail-a', 'racket-d', 'racket-c', 'racket-a', 'nonsense', 5], 'equipped' => ['racket' => 'racket-d', 'shirt' => 'shirt-c'] + self::BASIC];
        DB::table('game_progress')->insert(['user_id' => $this->a->id, 'version' => 1, 'data' => json_encode($progress)]);
        // 2450 pays for 1200, not for 1400 on top, and then for 900.
        $state = $this->state();
        $this->assertSame([350, ['racket-c', 'trail-a']], [$state['balance'], $state['items']]);
        $this->assertEquals(self::BASIC, $state['outfit']);
        $this->assertSame(['opening' => 2450, 'opening:racket-c' => -1200, 'opening:trail-a' => -900], $this->ledger($this->a));

        // What a browser writes there later has no effect.
        DB::table('game_progress')->update(['data' => json_encode(['purchased' => ['shirt-c']])]);
        $this->assertSame($state['items'], $this->state()['items']);
    }

    public function test_f04_01_buying_with_the_exact_balance_and_sending_the_request_again(): void
    {
        $this->shop(300, ['racket-c' => 300]);
        $request = (string) Str::uuid();
        $first = $this->buy('racket-c', 300, $request)->assertOk()->assertJsonPath('data.balance', 0)->assertJsonPath('data.items', ['racket-c'])->json('data.transaction');
        $this->assertSame([-300, 0, 'racket-c'], [$first['amount'], $first['balance'], $first['item']]);
        $this->assertSame($first, $this->buy('racket-c', 300, strtoupper($request))->assertOk()->json('data.transaction'));
        $this->buy('racket-c', 300)->assertStatus(409)->assertJsonPath('errors.code', ['owned']);
        $this->buy('racket-d', 1400, $request)->assertStatus(409)->assertJsonPath('errors.code', ['request_used']);
        $this->assertSame(['opening' => 300, 'buy:'.$request => -300], $this->ledger($this->a));
        $this->assertSame([0, ['racket-c']], [$this->state()['balance'], $this->state()['items']]);
    }

    public function test_f04_02_too_few_coins(): void
    {
        $this->shop(299, ['shoes-c' => 300, 'shirt-c' => 200, 'pants-c' => 200]);
        $this->buy('shoes-c', 300)->assertStatus(409)->assertJsonPath('errors.code', ['insufficient']);
        $this->assertSame([299, []], [$this->state()['balance'], $this->state()['items']]);
        $this->buy('shirt-c', 200)->assertOk()->assertJsonPath('data.balance', 99);
        $this->buy('pants-c', 200)->assertStatus(409)->assertJsonPath('errors.code', ['insufficient']);
        $this->assertSame([99, ['shirt-c']], [$this->state()['balance'], $this->state()['items']]);
        $this->assertCount(2, $this->ledger($this->a));
    }

    public function test_only_items_on_sale_at_the_shown_price_can_be_bought(): void
    {
        config(['badminton_economy.catalogue.items.shirt-c.retired' => true]);
        $this->state();
        foreach ([['shirt-c', 850, 'unavailable'], ['racket-a', 1, 'unavailable'], ['nonsense', 1, 'unavailable'], ['pants-c', 1, 'price_changed']] as [$item, $price, $code]) {
            $this->buy($item, $price)->assertStatus(409)->assertJsonPath('errors.code', [$code]);
        }
        foreach ([['request' => 'x'], ['item' => ['pants-c']], ['price' => 0], ['price' => null]] as $wrong) {
            $this->postJson('/api/badminton/purchases', $wrong + ['request' => (string) Str::uuid(), 'item' => 'pants-c', 'price' => 600])->assertUnprocessable();
        }
        $this->assertSame(['opening' => 2450], $this->ledger($this->a));
    }

    public function test_f04_03_guest_outfit_is_taken_over_without_retired_or_unowned_items(): void
    {
        config(['badminton_economy.catalogue.items.shirt-b.retired' => true, 'badminton_economy.catalogue.version' => 2]);
        $guest = ['racket' => 'racket-b', 'shirt' => 'shirt-b', 'shoes' => 'shoes-c', 'pants' => 'pants-b'];
        $valid = ['racket' => 'racket-b', 'shirt' => 'shirt-a', 'shoes' => 'shoes-a', 'pants' => 'pants-b'];
        $first = $this->putJson('/api/badminton/outfit', ['outfit' => $guest, 'guest' => true])->assertOk();
        $this->assertEquals($valid, $first->json('data.outfit'));
        $this->assertEqualsCanonicalizing(['shirt', 'shoes'], $first->json('data.repaired'));
        // The second device offers the same guest again.
        $this->assertEquals($valid, $this->putJson('/api/badminton/outfit', ['outfit' => $guest, 'guest' => true])->assertOk()->json('data.outfit'));
        $state = $this->state();
        $this->assertEquals([$valid, [], 2450, 2], [$state['outfit'], $state['items'], $state['balance'], $state['catalogue']['version']]);
        $this->assertSame(['opening' => 2450], $this->ledger($this->a));
        // Nor does a guest replace what the member chose.
        $this->putJson('/api/badminton/outfit', ['outfit' => self::BASIC])->assertOk();
        $this->assertEquals(self::BASIC, $this->putJson('/api/badminton/outfit', ['outfit' => $guest, 'guest' => true])->assertOk()->json('data.outfit'));
    }

    public function test_an_outfit_holds_owned_items_in_their_own_slot_and_accessories_may_be_missing(): void
    {
        $this->buy('headband-a', 400)->assertOk();
        $wish = ['headband' => 'headband-a', 'socks' => 'socks-a', 'trail' => ['x'], 'racket' => 'shirt-b', 'cape' => 'cape-a'] + self::BASIC;
        $answer = $this->putJson('/api/badminton/outfit', ['outfit' => $wish])->assertOk();
        $this->assertEquals(self::BASIC + ['headband' => 'headband-a'], $answer->json('data.outfit'));
        $this->assertEqualsCanonicalizing(['racket', 'socks', 'trail'], $answer->json('data.repaired'));
        $this->assertEquals(self::BASIC, $this->putJson('/api/badminton/outfit', ['outfit' => self::BASIC])->assertOk()->assertJsonPath('data.repaired', [])->json('data.outfit'));
        $this->putJson('/api/badminton/outfit', ['outfit' => 'racket-a'])->assertUnprocessable();
        $this->assertNull($this->asUser($this->b)->state()['outfit']);
    }

    public function test_f04_05_a_match_pays_xp_and_coins_once(): void
    {
        $this->shop(10);
        $this->state();
        DB::table('badminton_profiles')->update(['xp' => 100]);
        $match = $this->finished();
        $this->report($match)->assertOk()->assertJsonPath('data.paid', [$this->a->id, $this->b->id]);
        $this->report($match)->assertOk()->assertJsonPath('data.paid', []);
        $state = $this->state();
        $this->assertSame([150, 30], [$state['xp'], $state['balance']]);
        $this->assertSame(['opening' => 10, 'match:'.$match['match'] => 20], $this->ledger($this->a));

        $cancelled = $this->finished(['end' => 'service', 'winner' => null]);
        $this->report($cancelled)->assertOk()->assertJsonPath('data.paid', []);
        $this->assertSame([$state['xp'], $state['balance']], [$this->state()['xp'], $this->state()['balance']]);
        $this->assertSame(0, DB::table('badminton_match_rewards')->where('match_id', $cancelled['match'])->count());
        $this->assertCount(2, $this->ledger($this->a));
    }

    public function test_f04_05_leaving_pays_only_who_stayed_and_only_after_a_minute(): void
    {
        foreach (['left', 'timeout'] as $end) {
            $this->report($this->finished(['end' => $end, 'gone' => $this->b->id, 'seconds' => 60]))->assertJsonPath('data.paid', [$this->a->id]);
            $this->report($this->finished(['end' => $end, 'gone' => $this->b->id, 'seconds' => 59]))->assertJsonPath('data.paid', []);
        }
    }

    public function test_f04_05_only_signed_reports_count(): void
    {
        $match = $this->finished();
        foreach ([null, '', 'another key'] as $key) {
            $this->report($match, $key)->assertForbidden();
        }
        config(['badminton.server_key' => '']);
        $this->report($match, '')->assertForbidden();
        config(['badminton.server_key' => self::KEY]);
        $this->report(['match' => 'x'] + $match)->assertUnprocessable();
        $this->report([])->assertUnprocessable();
        $this->assertSame(0, DB::table('badminton_match_rewards')->count());
        // A player whose account is gone does not hold up the other.
        $match['players'][1]['id'] = 999;
        $this->report($match)->assertOk()->assertJsonPath('data.paid', [$this->a->id]);
    }

    public function test_f05_02_day_and_week_turn_by_the_server_clock(): void
    {
        $quests = fn () => array_map(fn ($quest) => [$quest['wins'], $quest['goal'], $quest['resetsAt']], array_column($this->state()['quests'], null, 'id'));
        // Saturday.
        $this->at('2026-12-26T23:59:00Z');
        $this->report($this->finished());
        $this->assertSame(['daily' => [1, 1, '2026-12-27T00:00:00.000Z'], 'weekly' => [1, 3, '2026-12-28T00:00:00.000Z']], $quests());
        $this->at('2026-12-26T23:59:59Z');
        $this->assertSame([1, 1], [$quests()['daily'][0], $quests()['weekly'][0]]);
        $this->at('2026-12-27T00:00:00Z');
        $this->assertSame(['daily' => [0, 1, '2026-12-28T00:00:00.000Z'], 'weekly' => [1, 3, '2026-12-28T00:00:00.000Z']], $quests());
        $this->at('2026-12-28T00:00:00Z');
        $this->assertSame(['daily' => [0, 1, '2026-12-29T00:00:00.000Z'], 'weekly' => [0, 3, '2027-01-04T00:00:00.000Z']], $quests());
        // A report that was held up counts for the day the match ended.
        $this->report($this->finished(['endedAt' => '2026-12-27T23:59:59.900Z']));
        $this->assertSame([0, 0], [$quests()['daily'][0], $quests()['weekly'][0]]);
    }

    public function test_f05_02_only_wins_count(): void
    {
        $this->report($this->finished(['winner' => $this->b->id]));
        $this->report($this->finished(['end' => 'left', 'gone' => $this->b->id, 'seconds' => 5]));
        $this->assertSame([0, 0], array_column($this->state()['quests'], 'wins'));
        $this->postJson('/api/badminton/quests/daily/claim')->assertStatus(409)->assertJsonPath('errors.code', ['quest_unfinished']);
        $this->postJson('/api/badminton/quests/monthly/claim')->assertNotFound();
        $this->assertSame([1, 1], array_column($this->asUser($this->b)->state()['quests'], 'wins'));
    }

    public function test_f05_03_daily_weekly_and_season_letter_pay_once(): void
    {
        $this->shop(0);
        config(['badminton_economy.match.coins' => 0, 'badminton_economy.quests.daily.coins' => 10, 'badminton_economy.quests.weekly.coins' => 30]);
        $this->at('2026-12-25T10:00:00Z');
        foreach (range(1, 3) as $n) {
            $this->report($this->finished());
        }
        foreach (range(1, 2) as $n) {
            $this->artisan('badminton:mail', ['key' => 'season-1', 'title' => 'Quà mùa 1', 'body' => 'Cảm ơn bạn.', 'coins' => 100, '--user' => [$this->a->id]])->assertSuccessful();
        }
        $this->assertCount(1, $this->state()['mails']);
        $mail = $this->state()['mails'][0]['id'];
        foreach (range(1, 2) as $n) {
            foreach (['quests/daily', 'quests/weekly', 'mails/'.$mail] as $reward) {
                $this->postJson('/api/badminton/'.$reward.'/claim')->assertOk();
            }
        }
        $state = $this->asUser($this->a)->state();
        $this->assertSame([140, [true, true], true], [$state['balance'], array_column($state['quests'], 'claimed'), $state['mails'][0]['claimed']]);
        $this->assertSame([10, 30, 100], array_values(array_filter($this->ledger($this->a))));
        // Somebody else's letter is not there.
        $this->asUser($this->b)->postJson('/api/badminton/mails/'.$mail.'/claim')->assertNotFound();
        $this->assertSame([], $this->state()['mails']);
        // The next day has a reward of its own.
        $this->at('2026-12-26T10:00:00Z');
        $this->report($this->finished());
        $this->postJson('/api/badminton/quests/daily/claim')->assertOk()->assertJsonPath('data.balance', 150);
    }

    public function test_f05_04_an_event_takes_players_from_its_opening_until_just_before_its_close(): void
    {
        config(['badminton_economy.events' => [['id' => 'cup-1', 'title' => 'Cúp thử', 'text' => 'Một giờ.', 'opens_at' => '2026-12-25T09:00:00Z', 'closes_at' => '2026-12-25T10:00:00Z']]]);
        $join = fn () => $this->postJson('/api/badminton/events/cup-1/join');
        $this->at('2026-12-25T08:59:59Z');
        $join()->assertStatus(409)->assertJsonPath('errors.code', ['event_not_open']);
        $this->assertSame([['id' => 'cup-1', 'title' => 'Cúp thử', 'text' => 'Một giờ.', 'opensAt' => '2026-12-25T09:00:00.000Z', 'closesAt' => '2026-12-25T10:00:00.000Z', 'joined' => false]], $this->state()['events']);
        $this->at('2026-12-25T09:59:59Z');
        $join()->assertOk()->assertJsonPath('data.events.0.joined', true);
        $this->at('2026-12-25T10:00:00Z');
        $join()->assertOk();
        $this->asUser($this->b);
        $join()->assertStatus(409)->assertJsonPath('errors.code', ['event_over']);
        $this->postJson('/api/badminton/events/none/join')->assertNotFound();
        $this->assertSame([$this->a->id], DB::table('badminton_event_entries')->pluck('user_id')->all());
    }
}
