<?php

namespace Tests\Feature\Badminton;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BotBootstrapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'bots_test', 'database.connections.bots_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array', 'badminton.server_key' => 'test-only-server-key']);
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table', '2026_12_06_100000_add_auth_version_to_users_table', '2024_01_01_000002_create_products_table', '2024_01_01_000007_create_member_equipments_table', '2026_10_31_100000_create_social_profile_tables', '2026_12_25_000000_create_badminton_profiles_table', '2026_12_25_010000_add_player_fields_to_badminton_profiles_table', '2026_12_27_000000_create_badminton_bots_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
    }

    private function bootstrap(array $input, string $key = 'test-only-server-key')
    {
        $body = json_encode($input);
        return $this->call('POST', '/api/badminton/bot-bootstrap', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_BADMINTON_SIGNATURE' => hash_hmac('sha256', $body, $key),
        ], $body);
    }

    public function test_signed_bootstrap_provisions_and_reuses_sixty_accounts(): void
    {
        $input = ['purpose' => 'badminton-bot-bootstrap', 'at' => now()->timestamp];
        $first = $this->bootstrap($input)->assertOk()->assertJsonCount(60)->json();
        $this->assertSame($first, $this->bootstrap($input)->assertOk()->json());
        $this->assertSame(60, DB::table('badminton_bots')->count());
        $this->assertSame(['id', 'name', 'character', 'level'], array_keys($first[0]));
    }

    public function test_invalid_or_expired_signatures_cannot_create_or_read_accounts(): void
    {
        $input = ['purpose' => 'badminton-bot-bootstrap', 'at' => now()->timestamp];
        $this->postJson('/api/badminton/bot-bootstrap', $input)->assertForbidden();
        $this->bootstrap($input, 'incorrect')->assertForbidden();
        $this->bootstrap(['purpose' => 'match-report', 'at' => now()->timestamp])->assertForbidden();
        $this->bootstrap(['purpose' => 'badminton-bot-bootstrap', 'at' => now()->timestamp - 61])->assertForbidden();
        config(['badminton.server_key' => '']);
        $this->bootstrap($input, '')->assertForbidden();
        $this->assertSame(0, DB::table('badminton_bots')->count());
    }
}
