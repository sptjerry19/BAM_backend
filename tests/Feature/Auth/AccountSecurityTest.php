<?php

namespace Tests\Feature\Auth;

use App\Jobs\Auth\SendPasswordResetLink;
use App\Models\Court;
use App\Models\Member;
use App\Models\MemberEquipment;
use App\Models\Product;
use App\Models\User;
use App\Notifications\PasswordResetLink;
use App\Services\Auth\PasswordResetService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\UsesSecurityDatabase;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use UsesSecurityDatabase;

    private User $owner;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['owner', 'other'] as $name) {
            $member = Member::create(['name' => $name, 'email' => $name.'@example.test', 'join_date' => '2026-12-06', 'phone' => '0900000000']);
            $this->$name = User::create(['name' => $name, 'email' => $member->email, 'password' => 'old-password', 'role' => 'user', 'member_id' => $member->id]);
        }
    }

    private function token(User $user): string
    {
        return auth('api')->login($user->fresh());
    }

    private function resetToken(): string
    {
        Notification::fake();
        $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertOk()->assertJsonPath('data', null)->assertJsonMissingPath('data.reset_token');
        $token = '';
        Notification::assertSentTo($this->owner, PasswordResetLink::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        return $token;
    }

    private function resetBody(string $token, ?string $email = null): array
    {
        return ['email' => $email ?? $this->owner->email, 'token' => $token, 'password' => 'new-password', 'password_confirmation' => 'new-password'];
    }

    public function test_forgot_responses_and_queued_work_do_not_disclose_account_existence(): void
    {
        Queue::fake();
        $known = $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertOk()->json();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'missing@example.test'])->assertOk()->json();
        $this->assertSame($known, $unknown);
        $this->assertNull($known['data']);
        Queue::assertPushed(SendPasswordResetLink::class, 2);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_token_is_only_delivered_by_mail_and_stored_hashed(): void
    {
        $token = $this->resetToken();
        $stored = DB::table('password_reset_tokens')->where('email', $this->owner->email)->value('token');
        $this->assertNotSame($token, $stored);
        $this->assertTrue(Hash::check($token, $stored));
        Notification::assertSentTo($this->owner, PasswordResetLink::class, function ($notification) use ($token) {
            $url = $notification->toMail($this->owner)->actionUrl;
            $this->assertSame('127.0.0.1', parse_url($url, PHP_URL_HOST));
            $this->assertSame('/reset-password', parse_url($url, PHP_URL_PATH));
            $this->assertNull(parse_url($url, PHP_URL_QUERY));
            parse_str(parse_url($url, PHP_URL_FRAGMENT), $fragment);
            $this->assertSame($token, $fragment['token']);
            $this->assertSame($this->owner->email, $fragment['email']);
            return true;
        });
    }

    public function test_mail_cooldown_preserves_the_existing_link(): void
    {
        $this->resetToken();
        $hash = DB::table('password_reset_tokens')->value('token');
        $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertOk();
        Notification::assertSentTo($this->owner, PasswordResetLink::class, 1);
        $this->assertSame($hash, DB::table('password_reset_tokens')->value('token'));
    }

    public function test_missing_mail_transport_has_the_same_failure_for_any_address(): void
    {
        config(['mail.default' => 'log']);
        $known = $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertStatus(503)->json();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'missing@example.test'])->assertStatus(503)->json();
        $this->assertSame($known, $unknown);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_failover_to_log_is_also_refused(): void
    {
        config(['mail.default' => 'failover']);
        $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertStatus(503);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_mail_failure_rolls_back_token_creation_for_a_queue_retry(): void
    {
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('Synthetic delivery failure'));
        try {
            app(PasswordResetService::class)->deliver($this->owner->email, 'vi');
            $this->fail('Mail failure must reach the queue retry mechanism.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Synthetic delivery failure', $exception->getMessage());
        }
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_sync_mail_failure_has_the_same_neutral_response_for_any_address(): void
    {
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('Synthetic failure'));
        $known = $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertOk()->json();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'missing@example.test'])->assertOk()->json();
        $this->assertSame($known, $unknown);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_production_requires_an_async_queue_before_looking_up_any_account(): void
    {
        $this->app->instance('env', 'production');
        config(['auth.password_reset_frontend_url' => 'https://example.test', 'mail.default' => 'smtp']);
        $known = $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertStatus(503)->json();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'missing@example.test'])->assertStatus(503)->json();
        $this->assertSame($known, $unknown);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_reset_without_the_mail_token_fails_without_changing_password(): void
    {
        $this->postJson('/api/reset-password', $this->resetBody('wrong'))->assertUnprocessable();
        $this->assertTrue(Hash::check('old-password', $this->owner->fresh()->password));
    }

    public function test_reset_token_cannot_be_used_for_another_account(): void
    {
        $token = $this->resetToken();
        $this->postJson('/api/reset-password', $this->resetBody($token, $this->other->email))->assertUnprocessable();
        $this->assertTrue(Hash::check('old-password', $this->other->fresh()->password));
    }

    public function test_expired_token_is_refused(): void
    {
        $token = $this->resetToken();
        $this->travel(61)->minutes();
        $this->postJson('/api/reset-password', $this->resetBody($token))->assertUnprocessable();
        $this->assertTrue(Hash::check('old-password', $this->owner->fresh()->password));
    }

    public function test_reset_token_is_single_use_and_password_is_validated(): void
    {
        $token = $this->resetToken();
        $bad = $this->resetBody($token);
        $bad['password_confirmation'] = 'mismatch';
        $this->postJson('/api/reset-password', $bad)->assertUnprocessable();
        $this->postJson('/api/reset-password', $this->resetBody($token))->assertOk();
        $this->assertTrue(Hash::check('new-password', $this->owner->fresh()->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
        $this->postJson('/api/reset-password', $this->resetBody($token))->assertUnprocessable();
    }

    public function test_reset_revokes_all_tokens_and_refresh_even_without_a_blacklist(): void
    {
        config(['jwt.blacklist_enabled' => false]);
        $first = $this->token($this->owner);
        $second = $this->token($this->owner);
        $token = $this->resetToken();
        $this->postJson('/api/reset-password', $this->resetBody($token))->assertOk();
        foreach ([$first, $second] as $old) {
            $this->withToken($old)->getJson('/api/me')->assertUnauthorized();
            $this->postJson('/api/refresh')->assertUnauthorized();
            $this->postJson('/api/orders', [])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => $this->owner->email, 'password' => 'new-password'])->assertOk();
    }

    public function test_refresh_preserves_version_and_is_revoked_by_later_password_change(): void
    {
        $this->owner->auth_version = 4;
        $this->owner->save();
        $old = $this->token($this->owner);
        $fresh = $this->withToken($old)->postJson('/api/refresh')->assertOk()->json('data.access_token');
        $this->withToken($fresh)->getJson('/api/me')->assertOk();
        $this->putJson('/api/me', ['name' => 'owner', 'email' => $this->owner->email, 'current_password' => 'old-password', 'password' => 'changed-password', 'password_confirmation' => 'changed-password'])->assertOk();
        $this->withToken($fresh)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/refresh')->assertUnauthorized();
        $this->assertSame(5, $this->owner->fresh()->auth_version);
    }

    public function test_wrong_current_password_does_not_revoke_a_valid_session(): void
    {
        $token = $this->token($this->owner);
        $this->withToken($token)->putJson('/api/me', ['name' => 'owner', 'email' => $this->owner->email, 'current_password' => 'wrong', 'password' => 'changed-password', 'password_confirmation' => 'changed-password'])->assertUnprocessable();
        $this->getJson('/api/me')->assertOk();
        $this->assertSame(0, $this->owner->fresh()->auth_version);
    }

    public function test_changing_password_removes_pending_reset_links(): void
    {
        $reset = $this->resetToken();
        $this->withToken($this->token($this->owner))->putJson('/api/me', ['name' => 'owner', 'email' => $this->owner->email, 'current_password' => 'old-password', 'password' => 'changed-password', 'password_confirmation' => 'changed-password'])->assertOk();
        $this->postJson('/api/reset-password', $this->resetBody($reset))->assertUnprocessable();
    }

    public function test_query_and_body_tokens_do_not_authenticate(): void
    {
        $token = $this->token($this->owner);
        $this->withHeaders(['Authorization' => ''])->getJson('/api/me?token='.$token)->assertUnauthorized();
        $this->postJson('/api/refresh', ['token' => $token])->assertUnauthorized();
    }

    public function test_hidden_member_tokens_are_refused_and_admin_uses_current_database_role(): void
    {
        $token = $this->token($this->owner);
        $this->owner->member->update(['status' => 'inactive']);
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->other->update(['role' => 'admin']);
        $adminToken = $this->token($this->other);
        $this->other->update(['role' => 'user']);
        $this->withToken($adminToken)->getJson('/api/members')->assertForbidden();
    }

    public function test_password_recovery_remains_available_with_an_invalid_bearer_header(): void
    {
        Notification::fake();
        $this->withToken('invalid')->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertOk();
    }

    public function test_forgot_rate_limit_is_case_insensitive_and_returns_retry_after(): void
    {
        Queue::fake();
        foreach ([$this->owner->email, strtoupper($this->owner->email), $this->owner->email] as $email) {
            $this->postJson('/api/forgot-password', ['email' => $email])->assertOk();
        }
        $this->postJson('/api/forgot-password', ['email' => $this->owner->email])->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('success', false);
    }

    public function test_reset_rate_limit_cannot_be_bypassed_by_different_tokens(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/reset-password', $this->resetBody('wrong-'.$i))->assertUnprocessable();
        }
        $this->postJson('/api/reset-password', $this->resetBody('wrong-again'))->assertStatus(429);
    }

    public function test_login_is_limited_per_email_and_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => $this->owner->email, 'password' => 'wrong'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => strtoupper($this->owner->email), 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_ip_limit_applies_across_different_emails(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/login', ['email' => 'unknown'.$i.'@example.test', 'password' => 'wrong'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'another@example.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_malformed_email_inputs_are_validation_errors_not_limiter_errors(): void
    {
        foreach (['login', 'register', 'forgot-password', 'reset-password'] as $endpoint) {
            $this->postJson('/api/'.$endpoint, ['email' => ['unexpected'], 'password' => 'wrong'])->assertUnprocessable();
        }
    }

    public function test_expired_bearer_does_not_block_public_browsing(): void
    {
        $token = $this->token($this->owner);
        $this->travel(auth('api')->factory()->getTTL() + 1)->minutes();
        foreach (['/api/courts', '/api/products'] as $path) {
            $guest = $this->withHeaders(['Authorization' => ''])->getJson($path)->assertOk()->json();
            $this->withToken($token)->getJson($path)->assertOk()->assertExactJson($guest);
        }
    }

    public function test_expired_bearer_uses_guest_privacy_on_public_profiles(): void
    {
        $token = $this->token($this->owner);
        $path = '/api/profiles/'.$this->owner->id;
        $this->withToken($token)->getJson($path)->assertOk()->assertJsonPath('data.is_owner', true);
        $this->travel(auth('api')->factory()->getTTL() + 1)->minutes();
        $this->withToken($token)->getJson($path)->assertOk()
            ->assertJsonPath('data.is_owner', false)->assertJsonMissingPath('data.email');
    }

    public function test_revoked_bearer_cannot_restore_owner_privileges_on_public_profiles(): void
    {
        $token = $this->token($this->owner);
        $this->owner->auth_version++;
        $this->owner->save();
        $this->withToken($token)->getJson('/api/profiles/'.$this->owner->id)->assertOk()
            ->assertJsonPath('data.is_owner', false)->assertJsonMissingPath('data.email');
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_expired_bearer_still_cannot_access_protected_reads_or_write_as_a_guest(): void
    {
        $token = $this->token($this->owner);
        $this->travel(auth('api')->factory()->getTTL() + 1)->minutes();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/orders', [])->assertUnauthorized();
    }

    public function test_expired_session_is_renewed_until_the_refresh_window_ends(): void
    {
        $token = $this->token($this->owner);
        $this->travel(auth('api')->factory()->getTTL() + 1)->minutes();
        $fresh = $this->withToken($token)->postJson('/api/refresh')->assertOk()
            ->assertJsonPath('data.user.id', $this->owner->id)->json('data.access_token');
        $this->withToken($fresh)->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $this->owner->id);
        // Renewing one session must not make expired tokens work anywhere else.
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();

        $this->travel(config('jwt.refresh_ttl') + 1)->minutes();
        $this->withToken($fresh)->postJson('/api/refresh')->assertUnauthorized();
    }

    public function test_expired_session_is_not_renewed_after_a_password_change_or_for_a_hidden_member(): void
    {
        $revoked = $this->token($this->owner);
        $hidden = $this->token($this->other);
        $this->owner->auth_version++;
        $this->owner->save();
        $this->other->member->update(['status' => 'inactive']);
        $this->travel(auth('api')->factory()->getTTL() + 1)->minutes();
        foreach ([$revoked, $hidden] as $token) {
            $this->withToken($token)->postJson('/api/refresh')->assertUnauthorized()->assertJsonMissingPath('data.access_token');
        }
    }

    public function test_renewal_can_be_repeated_briefly_when_its_answer_was_lost(): void
    {
        $token = $this->token($this->owner);
        $this->withToken($token)->postJson('/api/refresh')->assertOk();
        $this->withToken($token)->postJson('/api/refresh')->assertOk();
        $this->travel(config('jwt.blacklist_grace_period') + 1)->seconds();
        $this->withToken($token)->postJson('/api/refresh')->assertUnauthorized();
    }

    public function test_signing_out_ends_the_session_at_once(): void
    {
        $token = $this->token($this->owner);
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->withToken($token)->postJson('/api/refresh')->assertUnauthorized();
    }

    private function orderBody(): array
    {
        $product = Product::create(['name' => 'Fixture', 'brand' => 'G1', 'category' => 'racket', 'price' => 500000, 'stock' => 5]);
        return ['customer_name' => 'Fixture', 'customer_phone' => '0900000000', 'customer_email' => 'fixture@example.test', 'shipping_address' => 'Fixture address', 'payment_method' => 'cod', 'items' => [['product_id' => (string) $product->id, 'qty' => 1]]];
    }

    public function test_order_identity_is_derived_from_auth_not_client_input(): void
    {
        $body = $this->orderBody();
        $this->withToken($this->token($this->owner))->postJson('/api/orders', $body + ['member_id' => (string) $this->other->member_id])->assertUnprocessable()->assertJsonValidationErrors('member_id');
        $this->postJson('/api/orders', $body)->assertCreated()->assertJsonPath('data.member_id', $this->owner->member_id);
    }

    public function test_guest_order_stays_unlinked_and_invalid_token_cannot_impersonate(): void
    {
        $body = $this->orderBody();
        $this->postJson('/api/orders', $body)->assertCreated()->assertJsonPath('data.member_id', null);
        $this->withToken('bad')->postJson('/api/orders', $body)->assertUnauthorized();
    }

    public function test_booking_cannot_be_attached_to_another_member(): void
    {
        $court = Court::create(['name' => 'G1', 'address' => 'Fixture', 'district' => 'G1', 'price' => 100000, 'surfaces' => 'Mat', 'courts' => 2, 'hours' => '06:00–22:00']);
        $body = ['court_id' => $court->id, 'booking_date' => now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString(), 'slots' => [['court_number' => 1, 'start_time' => '10:00', 'hours' => 2]], 'customer_name' => 'G1', 'customer_phone' => '0900000000', 'customer_email' => 'g1@example.test', 'payment_method' => 'venue'];
        $this->withToken($this->token($this->owner))->postJson('/api/bookings', $body + ['member_id' => $this->other->member_id])->assertUnprocessable()->assertJsonValidationErrors('member_id');
        $this->postJson('/api/bookings', $body)->assertCreated()->assertJsonPath('data.bookings.0.member_id', $this->owner->member_id);
    }

    public function test_private_member_data_and_equipment_are_not_exposed_to_other_users(): void
    {
        $equipment = MemberEquipment::create(['member_id' => $this->owner->member_id, 'name' => 'Private', 'category' => 'racket', 'price' => 999, 'notes' => 'Private notes']);
        $this->withToken($this->token($this->other))->getJson('/api/members/'.$this->owner->member_id)->assertOk()->assertJsonMissingPath('data.email')->assertJsonMissingPath('data.phone')->assertJsonMissingPath('data.total_cost');
        $this->getJson('/api/members/'.$this->owner->member_id.'/custom-equipments')->assertForbidden();
        $this->deleteJson('/api/custom-equipments/'.$equipment->id)->assertForbidden();
        $this->patchJson('/api/members/'.$this->owner->member_id.'/status', ['status' => 'inactive'])->assertForbidden();
        $this->withToken($this->token($this->owner))->getJson('/api/members/'.$this->owner->member_id)->assertOk()->assertJsonPath('data.email', $this->owner->email);
        $this->other->update(['role' => 'admin']);
        $this->withToken($this->token($this->other))->getJson('/api/members/'.$this->owner->member_id)->assertOk()->assertJsonPath('data.email', $this->owner->email);
    }
}
