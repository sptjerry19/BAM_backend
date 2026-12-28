<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCode;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthRecoveryTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'auth_test', 'database.connections.auth_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'cache.default' => 'array',
            'jwt.blacklist_grace_period' => 30]);
        foreach (['2014_10_12_000000_create_users_table', '2014_10_12_100000_create_password_reset_tokens_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        $member = Member::create(['name' => 'A', 'email' => 'a@example.test', 'phone' => '0900000000', 'join_date' => '2026-10-31', 'total_cost' => 0]);
        $this->user = User::create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'old-password', 'role' => 'user', 'member_id' => $member->id]);
    }

    /** The guard outlives a request only in tests; without this it keeps the previous user and token. */
    private function freshRequest(string $token): self
    {
        auth('api')->forgetUser();
        app('tymon.jwt')->unsetToken();

        return $this->withToken($token);
    }

    private function refreshWith(string $token)
    {
        return $this->freshRequest($token)->postJson('/api/refresh');
    }

    public function test_reset_code_is_mailed_and_never_returned(): void
    {
        Mail::fake();
        $known = $this->postJson('/api/forgot-password', ['email' => 'a@example.test'])->assertOk();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'nobody@example.test'])->assertOk();
        $this->assertSame($unknown->json(), $known->json());
        $this->assertNull($known->json('data'));

        $code = '';
        Mail::assertSentCount(1);
        Mail::assertSent(PasswordResetCode::class, function ($mail) use (&$code) {
            $code = $mail->code;

            return $mail->hasTo('a@example.test') && str_contains($mail->render(), $mail->code);
        });
        $this->assertStringNotContainsString($code, $known->getContent());

        $data = ['email' => 'a@example.test', 'password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->postJson('/api/reset-password', $data + ['token' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/reset-password', $data + ['token' => $code])->assertOk();
        $this->postJson('/api/reset-password', $data + ['token' => $code])->assertStatus(422);
        $this->postJson('/api/login', ['email' => 'a@example.test', 'password' => 'new-password'])->assertOk();
    }

    public function test_repeated_requests_send_one_mail_a_minute(): void
    {
        Mail::fake();
        $this->postJson('/api/forgot-password', ['email' => 'a@example.test'])->assertOk();
        $this->postJson('/api/forgot-password', ['email' => 'a@example.test'])->assertOk();
        Mail::assertSentCount(1);
        $this->travel(61)->seconds();
        $this->postJson('/api/forgot-password', ['email' => 'a@example.test'])->assertOk();
        Mail::assertSentCount(2);
    }

    public function test_a_failing_mailer_looks_the_same_and_allows_a_retry(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $this->postJson('/api/forgot-password', ['email' => 'a@example.test'])->assertOk();
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_expired_session_can_be_renewed_within_the_refresh_window(): void
    {
        $token = auth('api')->login($this->user);
        $this->travel(config('jwt.ttl') + 60)->minutes();
        $this->freshRequest($token)->getJson('/api/me')->assertUnauthorized();
        $new = $this->refreshWith($token)->assertOk()->assertJsonPath('data.user.id', $this->user->id)->json('data.access_token');
        $this->freshRequest($new)->getJson('/api/me')->assertOk();

        $this->travel(config('jwt.refresh_ttl') + 1)->minutes();
        $this->refreshWith($new)->assertUnauthorized();
        $this->refreshWith('garbage')->assertUnauthorized();
    }

    public function test_two_tabs_may_renew_the_same_session_together(): void
    {
        $token = auth('api')->login($this->user);
        $this->refreshWith($token)->assertOk();
        $this->refreshWith($token)->assertOk();
        $this->travel(31)->seconds();
        $this->refreshWith($token)->assertUnauthorized();
    }

    public function test_logout_and_hidden_accounts_cannot_renew(): void
    {
        $token = auth('api')->login($this->user);
        $this->freshRequest($token)->postJson('/api/logout')->assertOk();
        $this->refreshWith($token)->assertUnauthorized();

        $token = auth('api')->login($this->user);
        $this->user->member->update(['status' => 'inactive']);
        $this->refreshWith($token)->assertUnauthorized();
    }
}
