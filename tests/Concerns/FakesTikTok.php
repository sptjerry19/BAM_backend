<?php

namespace Tests\Concerns;

use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentProviderCredential;
use Closure;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * TikTok as documented (read 27/11/2026). Each endpoint has a default answer; a test
 * replaces only the one it is about. Nothing ever leaves the machine.
 */
trait FakesTikTok
{
    /** @var array<string, Closure> path fragment => answer */
    private array $tiktokAnswers = [];

    protected function configureTikTok(string $scopes = 'user.info.basic,video.publish,video.list,user.info.stats'): void
    {
        config([
            'content-studio.tiktok.enabled' => true,
            'content-studio.tiktok.redirect_uri' => 'https://jbam.test/api/content-studio/tiktok/callback',
            'content-studio.tiktok.media_base_url' => 'https://jbam.test',
            'content-studio.tiktok.scopes' => explode(',', $scopes),
            'services.tiktok.client_key' => 'client-key',
            'services.tiktok.client_secret' => 'client-secret-value',
        ]);
        $this->tiktokAnswers = [
            '/v2/post/publish/creator_info/query/' => fn () => $this->tiktokOk([
                'creator_nickname' => 'Jerry Badminton', 'creator_username' => 'jerrybadminton',
                'privacy_level_options' => ['PUBLIC_TO_EVERYONE', 'MUTUAL_FOLLOW_FRIENDS', 'SELF_ONLY'],
                'comment_disabled' => false, 'duet_disabled' => false, 'stitch_disabled' => false, 'max_video_post_duration_sec' => 180,
            ]),
            '/v2/post/publish/content/init/' => fn () => $this->tiktokOk(['publish_id' => 'p_pub_url~v2.123']),
            '/v2/post/publish/video/init/' => fn () => $this->tiktokOk(['publish_id' => 'v_pub_url~v2.456']),
            '/v2/post/publish/status/fetch/' => fn () => $this->tiktokOk(['status' => 'PROCESSING_DOWNLOAD']),
            '/v2/video/query/' => fn () => $this->tiktokOk(['videos' => []]),
            '/v2/user/info/' => fn () => $this->tiktokOk(['user' => ['open_id' => 'open-1', 'display_name' => 'Jerry', 'follower_count' => 1000]]),
            '/v2/oauth/token/' => fn () => Http::response($this->tokenBody('2')),
            '/v2/oauth/revoke/' => fn () => Http::response('{}'),
        ];

        Http::swap(new Factory);
        Http::fake(function (Request $request) {
            foreach ($this->tiktokAnswers as $fragment => $answer) {
                if (str_contains($request->url(), $fragment)) {
                    return $answer($request);
                }
            }

            return Http::response('unexpected', 599);
        });
    }

    /** Replace the answer of the one endpoint whose path contains $fragment. */
    protected function answer(string $fragment, Closure $with): void
    {
        $matches = array_values(array_filter(array_keys($this->tiktokAnswers), fn (string $path) => str_contains($path, $fragment)));
        if (count($matches) !== 1) {
            throw new \LogicException("'{$fragment}' does not name exactly one TikTok endpoint.");
        }
        $this->tiktokAnswers[$matches[0]] = $with;
    }

    /** @param array<string, mixed> $data */
    protected function tiktokOk(array $data): mixed
    {
        return Http::response(['data' => $data, 'error' => ['code' => 'ok', 'message' => '', 'log_id' => 'l']]);
    }

    protected function tiktokError(int $status, string $code): mixed
    {
        return Http::response(['data' => [], 'error' => ['code' => $code, 'message' => "refused: {$code}", 'log_id' => 'l']], $status);
    }

    /** @return array<string, mixed> */
    protected function tokenBody(string $n, string $scope = 'user.info.basic,video.publish,video.list,user.info.stats'): array
    {
        return [
            'access_token' => "act.access-{$n}", 'refresh_token' => "rft.refresh-{$n}", 'expires_in' => 86400, 'refresh_expires_in' => 31536000,
            'open_id' => 'open-1', 'scope' => $scope, 'token_type' => 'Bearer',
        ];
    }

    protected function connectedAccount(string $scopes = 'user.info.basic,video.publish,video.list,user.info.stats'): ContentProviderCredential
    {
        return ContentProviderCredential::create([
            'channel_id' => ContentChannel::default()->id, 'provider' => 'tiktok', 'open_id' => 'open-1', 'display_name' => 'Jerry',
            'scopes' => $scopes, 'access_token' => 'act.access-1', 'refresh_token' => 'rft.refresh-1',
            'access_expires_at' => now()->addDay(), 'refresh_expires_at' => now()->addYear(),
        ]);
    }

    /** @return list<Request> requests sent to one endpoint */
    protected function sentTo(string $fragment): array
    {
        return collect(Http::recorded())->map(fn ($pair) => $pair[0])->filter(fn (Request $r) => str_contains($r->url(), $fragment))->values()->all();
    }
}
