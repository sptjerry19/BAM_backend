<?php

namespace Tests\Feature\ContentStudio;

use App\Models\ContentStudio\ContentEvent;
use App\Models\ContentStudio\ContentProviderCredential;
use App\Models\User;
use App\Services\ContentStudio\Publishers\TikTok\TikTokAccount;
use App\Services\ContentStudio\Publishers\TikTok\TikTokException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesTikTok;
use Tests\Concerns\UsesContentStudioDatabase;
use Tests\TestCase;

class TikTokAccountTest extends TestCase
{
    use FakesTikTok;
    use UsesContentStudioDatabase;

    private const BASE = '/api/admin/content-studio/tiktok';

    private const CALLBACK = '/api/content-studio/tiktok/callback';

    private function admin(): User
    {
        foreach (['2014_10_12_000000_create_users_table', '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }

        return User::create(['name' => 'Admin', 'email' => 'a@example.test', 'password' => 'test-password', 'role' => 'admin']);
    }

    private function account(): TikTokAccount
    {
        return app(TikTokAccount::class);
    }

    private function state(): string
    {
        parse_str((string) parse_url($this->account()->authorizeUrl('admin:1'), PHP_URL_QUERY), $query);

        return $query['state'];
    }

    public function test_it_is_off_and_says_what_is_missing(): void
    {
        $health = $this->account()->health();

        $this->assertFalse($health['ready']);
        $this->assertFalse($health['configured']);
        $problems = implode(' | ', $health['problems']);
        foreach (['CONTENT_TIKTOK_ENABLED', 'TIKTOK_CLIENT_KEY', 'TIKTOK_REDIRECT_URI', 'TIKTOK_MEDIA_BASE_URL', 'no TikTok account'] as $needle) {
            $this->assertStringContainsString($needle, $problems);
        }
        $this->expectException(TikTokException::class);
        $this->account()->authorizeUrl('admin:1');
    }

    public function test_the_authorisation_link_carries_the_documented_parameters(): void
    {
        $this->configureTikTok('user.info.basic,video.publish');

        $url = $this->account()->authorizeUrl('admin:1');

        $this->assertStringStartsWith('https://www.tiktok.com/v2/auth/authorize/?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame(['client-key', 'user.info.basic,video.publish', 'code', 'https://jbam.test/api/content-studio/tiktok/callback'],
            [$query['client_key'], $query['scope'], $query['response_type'], $query['redirect_uri']]);
        $this->assertSame(48, strlen($query['state']));
        $this->assertStringNotContainsString('client-secret-value', $url);
    }

    public function test_the_callback_exchanges_the_code_once_and_stores_encrypted_tokens(): void
    {
        $this->configureTikTok();
        $state = $this->state();

        $this->get(self::CALLBACK.'?code=the-code&state='.$state)->assertRedirect('/admin/content-studio?tiktok=connected');

        $sent = $this->sentTo('/v2/oauth/token/')[0];
        $this->assertSame(['authorization_code', 'the-code', 'client-key', 'client-secret-value'],
            [$sent['grant_type'], $sent['code'], $sent['client_key'], $sent['client_secret']]);
        $credential = ContentProviderCredential::sole();
        $this->assertSame(['act.access-2', 'Jerry', 'admin:1'], [$credential->access_token, $credential->display_name, $credential->connected_by]);
        $raw = DB::table('content_provider_credentials')->first();
        $this->assertStringNotContainsString('act.access-2', $raw->access_token);
        $this->assertStringNotContainsString('rft.refresh-2', $raw->refresh_token);
        $this->assertStringNotContainsString('act.access', json_encode($this->account()->health()).$credential->toJson());
        $this->assertStringNotContainsString('act.access', ContentEvent::all()->toJson());

        // the same link cannot be used again
        $this->get(self::CALLBACK.'?code=other&state='.$state)->assertRedirect('/admin/content-studio?tiktok=expired');
        $this->get(self::CALLBACK.'?code=other&state=forged')->assertRedirect('/admin/content-studio?tiktok=expired');
        $this->get(self::CALLBACK.'?error=access_denied&state=x')->assertRedirect('/admin/content-studio?tiktok=denied');
        $this->assertCount(1, $this->sentTo('/v2/oauth/token/'));
    }

    public function test_an_expiring_token_is_refreshed_and_the_new_refresh_token_replaces_the_old(): void
    {
        $this->configureTikTok();
        $this->connectedAccount()->update(['access_expires_at' => now()->addMinute()]);

        $this->assertSame('act.access-2', $this->account()->accessToken());
        $this->assertSame('act.access-2', $this->account()->accessToken(), 'still valid: no second call');

        $sent = $this->sentTo('/v2/oauth/token/');
        $this->assertCount(1, $sent);
        $this->assertSame(['refresh_token', 'rft.refresh-1'], [$sent[0]['grant_type'], $sent[0]['refresh_token']]);
        $this->assertSame('rft.refresh-2', ContentProviderCredential::sole()->refresh_token);
    }

    public function test_a_refused_refresh_is_remembered_without_losing_the_row(): void
    {
        $this->configureTikTok();
        $this->connectedAccount()->update(['access_expires_at' => now()->subMinute()]);
        $this->answer('/v2/oauth/token/', fn () => Http::response(['error' => 'invalid_grant', 'error_description' => 'Refresh token expired'], 400));

        try {
            $this->account()->accessToken();
            $this->fail('a token came back');
        } catch (TikTokException $e) {
            $this->assertSame(TikTokException::CREDENTIALS, $e->kind);
        }
        $this->assertStringContainsString('invalid_grant', ContentProviderCredential::sole()->last_error);
    }

    public function test_admin_endpoints_connect_show_and_disconnect(): void
    {
        $this->configureTikTok();
        $admin = $this->admin();
        $this->getJson(self::BASE)->assertUnauthorized();
        $this->postJson(self::BASE.'/connect')->assertUnauthorized();
        $this->deleteJson(self::BASE)->assertUnauthorized();
        $this->withToken(auth('api')->login($admin));

        $this->getJson(self::BASE)->assertOk()->assertJsonPath('data.connected', false);
        $this->assertStringContainsString('client_key=client-key', $this->postJson(self::BASE.'/connect')->assertOk()->json('data.authorize_url'));

        $this->connectedAccount();
        $response = $this->getJson(self::BASE)->assertOk()->assertJsonPath('data.ready', true)->assertJsonPath('data.metrics_available', true);
        $this->assertStringNotContainsString('act.access', $response->getContent());
        $this->deleteJson(self::BASE)->assertOk()->assertJsonPath('data.connected', false);
        $this->assertSame('act.access-1', $this->sentTo('/v2/oauth/revoke/')[0]['token']);
    }
}
