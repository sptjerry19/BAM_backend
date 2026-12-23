<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GameProgressTest extends TestCase
{
    private const URL = '/api/me/game-progress';

    private User $a;

    private User $b;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'progress_test', 'database.connections.progress_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array']);
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table', '2026_12_23_000000_create_game_progress_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        foreach (['a', 'b'] as $key) {
            $this->$key = User::create(['name' => $key, 'email' => $key.'@example.test', 'password' => 'test-password', 'role' => 'user']);
        }
    }

    private function asUser(User $user): self
    {
        auth('api')->forgetUser();

        return $this->withToken(auth('api')->login($user));
    }

    /** Sends the body exactly as written, so `{}` and `[]` stay distinct. */
    private function putRaw(string $body): TestResponse
    {
        return $this->call('PUT', self::URL, [], [], [], $this->transformHeadersToServerVars($this->defaultHeaders + ['Accept' => 'application/json', 'Content-Type' => 'application/json']), $body);
    }

    private function save(int $version, string $data): TestResponse
    {
        return $this->putRaw('{"version":'.$version.',"data":'.$data.'}');
    }

    private function stored(TestResponse $response): string
    {
        return json_encode(json_decode($response->getContent())->data->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function test_sign_in_is_required(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->putJson(self::URL, ['version' => 0, 'data' => ['stars' => 1]])->assertUnauthorized();
        $this->assertSame(0, DB::table('game_progress')->count());
    }

    public function test_reading_before_any_save_returns_version_zero(): void
    {
        $this->asUser($this->a)->getJson(self::URL)->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.version', 0)
            ->assertJsonPath('data.data', null);
    }

    public function test_first_save_and_update(): void
    {
        $this->asUser($this->a)->save(0, '{"stars":3}')->assertOk()->assertExactJsonStructure(['success', 'message', 'data' => ['version'], 'meta', 'errors'])->assertJsonPath('data.version', 1);
        $this->save(1, '{"stars":5}')->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.version', 2)->assertJsonPath('data.data.stars', 5);
        $this->assertSame(1, DB::table('game_progress')->count());
    }

    public function test_second_first_save_conflicts_and_returns_the_stored_copy(): void
    {
        $this->asUser($this->a)->save(0, '{"stars":3}')->assertOk();
        $this->save(0, '{"stars":9}')->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.data.stars', 3);
        $this->assertSame(1, DB::table('game_progress')->count());
    }

    public function test_stale_and_unknown_versions_conflict_without_writing(): void
    {
        $this->asUser($this->a)->save(4, '{"stars":1}')->assertStatus(409)->assertJsonPath('data.version', 0)->assertJsonPath('data.data', null);
        $this->assertSame(0, DB::table('game_progress')->count());

        $this->save(0, '{"stars":1}')->assertOk();
        $this->save(1, '{"stars":2}')->assertOk();
        foreach ([1, 3] as $version) {
            $this->save($version, '{"stars":9}')->assertStatus(409)->assertJsonPath('data.version', 2)->assertJsonPath('data.data.stars', 2);
        }
    }

    public function test_members_only_see_and_change_their_own_progress(): void
    {
        $this->asUser($this->a)->save(0, '{"stars":3}')->assertOk();
        $this->asUser($this->b)->getJson(self::URL)->assertOk()->assertJsonPath('data.version', 0)->assertJsonPath('data.data', null);
        $this->save(1, '{"stars":9}')->assertStatus(409)->assertJsonPath('data.data', null);
        $this->putRaw('{"version":0,"user_id":'.$this->a->id.',"data":{"stars":7}}')->assertOk();
        $this->getJson(self::URL)->assertJsonPath('data.data.stars', 7);
        $this->asUser($this->a)->getJson(self::URL)->assertJsonPath('data.version', 1)->assertJsonPath('data.data.stars', 3);
    }

    public function test_data_over_64_kib_is_rejected(): void
    {
        // {"note":""} is 11 bytes.
        $fits = '{"note":"'.str_repeat('a', 65536 - 11).'"}';
        $this->asUser($this->a)->save(0, $fits)->assertOk();
        $this->save(1, '{"note":"'.str_repeat('a', 65536 - 10).'"}')->assertUnprocessable()->assertJsonValidationErrorFor('data', 'errors');
        // The limit counts bytes, not characters.
        $this->save(1, '{"note":"'.str_repeat('ă', 33000).'"}')->assertUnprocessable();
        $this->getJson(self::URL)->assertJsonPath('data.version', 1);
    }

    public function test_wrong_types_are_rejected(): void
    {
        $this->asUser($this->a);
        foreach (['[]', '[1,2]', '"text"', '""', '5', 'true', 'null', str_repeat('{"a":', 100).'1'.str_repeat('}', 100), '{"a":1e999}'] as $data) {
            $this->save(0, $data)->assertUnprocessable()->assertJsonValidationErrorFor('data', 'errors');
        }
        foreach (['-1', '"0"', '1.5', 'null', 'true', '[]'] as $version) {
            $this->putRaw('{"version":'.$version.',"data":{}}')->assertUnprocessable()->assertJsonValidationErrorFor('version', 'errors');
        }
        $this->putRaw('{"data":{}}')->assertUnprocessable()->assertJsonValidationErrorFor('version', 'errors');
        $this->putRaw('{"version":0}')->assertUnprocessable()->assertJsonValidationErrorFor('data', 'errors');
        $this->putRaw('not json')->assertUnprocessable();
        $this->assertSame(0, DB::table('game_progress')->count());
    }

    public function test_empty_objects_lists_and_strings_come_back_unchanged(): void
    {
        $data = '{"lessons":{},"purchases":[],"nested":[{},[]],"keyed":{"0":1},"name":"  Cầu lông  ","note":""}';
        $this->asUser($this->a)->save(0, $data)->assertOk();
        $this->assertSame($data, $this->stored($this->getJson(self::URL)->assertOk()));
        $this->assertSame($data, $this->stored($this->save(0, '{}')->assertStatus(409)));

        $this->save(1, '{}')->assertOk();
        $this->assertSame('{}', $this->stored($this->getJson(self::URL)));
    }
}
