<?php

namespace App\Services\ContentStudio\Publishers\TikTok;

use App\Services\ContentStudio\Ops\ContentEventLogger;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin client of the TikTok endpoints we use (docs read 27/11/2026). It knows request
 * shapes and error meanings, nothing about our data.
 */
final class TikTokApi
{
    private const PERMISSION_CODES = [
        'spam_risk_too_many_posts', 'spam_risk_user_banned_from_posting', 'reached_active_user_cap',
        'unaudited_client_can_only_post_to_private_accounts', 'url_ownership_unverified', 'privacy_level_option_mismatch',
    ];

    private const CREDENTIAL_CODES = ['access_token_invalid', 'scope_not_authorized', 'invalid_grant'];

    public function __construct(private readonly ContentEventLogger $events) {}

    /** @param array<string, string> $form @return array<string, mixed> the token response */
    public function token(array $form): array
    {
        $response = $this->attempt(fn () => $this->http()->asForm()->post($this->url('/v2/oauth/token/'), $form + [
            'client_key' => (string) config('services.tiktok.client_key'),
            'client_secret' => (string) config('services.tiktok.client_secret'),
        ]), mayHaveEffect: false);

        $body = (array) $response->json();
        // token endpoints report errors as {error, error_description}
        if (! $response->successful() || isset($body['error']) || empty($body['access_token']) || empty($body['refresh_token'])) {
            $code = is_string($body['error'] ?? null) ? $body['error'] : 'token_error';
            $kind = $response->serverError() ? TikTokException::TRANSIENT : TikTokException::CREDENTIALS;

            throw new TikTokException($kind, $code, $this->events->scrub("TikTok token request failed ({$code}): ".($body['error_description'] ?? 'HTTP '.$response->status())));
        }

        return $body;
    }

    public function revoke(string $accessToken): void
    {
        $this->attempt(fn () => $this->http()->asForm()->post($this->url('/v2/oauth/revoke/'), [
            'client_key' => (string) config('services.tiktok.client_key'),
            'client_secret' => (string) config('services.tiktok.client_secret'),
            'token' => $accessToken,
        ]), mayHaveEffect: false);
    }

    /** @return array<string, mixed> */
    public function creatorInfo(string $token): array
    {
        return $this->call($token, '/v2/post/publish/creator_info/query/', (object) []);
    }

    /** Direct post of a video TikTok pulls from our URL. @param array<string, mixed> $postInfo @return string publish_id */
    public function initVideo(string $token, array $postInfo, string $videoUrl): string
    {
        return $this->publishId($this->call($token, '/v2/post/publish/video/init/', [
            'post_info' => $postInfo,
            'source_info' => ['source' => 'PULL_FROM_URL', 'video_url' => $videoUrl],
        ], mayHaveEffect: true));
    }

    /** @param array<string, mixed> $postInfo @param list<string> $images @return string publish_id */
    public function initPhotos(string $token, array $postInfo, array $images, bool $aiGenerated): string
    {
        return $this->publishId($this->call($token, '/v2/post/publish/content/init/', [
            'media_type' => 'PHOTO',
            'post_mode' => 'DIRECT_POST',
            'post_info' => $postInfo,
            'source_info' => ['source' => 'PULL_FROM_URL', 'photo_images' => $images, 'photo_cover_index' => 0],
            'is_aigc' => $aiGenerated,
        ], mayHaveEffect: true));
    }

    /** @return array<string, mixed> status, fail_reason, publicaly_available_post_id (TikTok's spelling) */
    public function status(string $token, string $publishId): array
    {
        return $this->call($token, '/v2/post/publish/status/fetch/', ['publish_id' => $publishId]);
    }

    /** @param list<string> $ids at most 20 @return list<array<string, mixed>> */
    public function videos(string $token, array $ids): array
    {
        $body = '{"filters":{"video_ids":['.implode(',', array_map(fn (string $id) => json_encode($id), $ids)).']}}';
        $data = $this->call($token, '/v2/video/query/?fields=id,share_url,create_time,view_count,like_count,comment_count,share_count', $body);

        return array_values((array) ($data['videos'] ?? []));
    }

    /** @param list<string> $fields @return array<string, mixed> */
    public function user(string $token, array $fields): array
    {
        $response = $this->attempt(fn () => $this->http()->withToken($token)->get($this->url('/v2/user/info/'), ['fields' => implode(',', $fields)]), mayHaveEffect: false);

        return (array) ($this->data($response, false)['user'] ?? []);
    }

    /** @param array<string, mixed>|object|string $body @return array<string, mixed> */
    private function call(string $token, string $path, array|object|string $body, bool $mayHaveEffect = false): array
    {
        $json = is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $response = $this->attempt(
            fn () => $this->http()->withToken($token)->withBody($json, 'application/json; charset=UTF-8')->post($this->url($path)),
            $mayHaveEffect,
        );

        return $this->data($response, $mayHaveEffect);
    }

    /** @return array<string, mixed> */
    private function data(Response $response, bool $mayHaveEffect): array
    {
        // TikTok ids are 64 bit: keep them as strings so no digit is lost
        $body = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING);
        $code = (string) ($body['error']['code'] ?? '');

        if ($response->successful() && $code === 'ok') {
            return (array) ($body['data'] ?? []);
        }

        $message = $this->events->scrub('TikTok HTTP '.$response->status().($code !== '' ? " ({$code})" : '').': '.($body['error']['message'] ?? 'no message'));
        $kind = match (true) {
            $response->status() === 429 || $code === 'rate_limit_exceeded' => TikTokException::RATE_LIMITED,
            $response->status() === 401 || in_array($code, self::CREDENTIAL_CODES, true) => TikTokException::CREDENTIALS,
            in_array($code, self::PERMISSION_CODES, true) => TikTokException::PERMISSIONS,
            $response->clientError() => TikTokException::INVALID,
            // 5xx, or 200 with a body we do not understand
            default => $mayHaveEffect ? TikTokException::UNKNOWN : TikTokException::TRANSIENT,
        };

        throw new TikTokException($kind, $code !== '' ? $code : 'http_'.$response->status(), $message);
    }

    /** @param array<string, mixed> $data */
    private function publishId(array $data): string
    {
        $id = (string) ($data['publish_id'] ?? '');
        if ($id === '') {
            throw new TikTokException(TikTokException::UNKNOWN, 'no_publish_id', 'TikTok accepted the request but returned no publish_id.');
        }

        return $id;
    }

    /** @param Closure(): Response $request */
    private function attempt(Closure $request, bool $mayHaveEffect): Response
    {
        try {
            return $request();
        } catch (ConnectionException $e) {
            // a timeout can happen after the server already acted
            throw new TikTokException($mayHaveEffect ? TikTokException::UNKNOWN : TikTokException::TRANSIENT, 'network',
                'Network error talking to TikTok: '.$this->events->scrub(mb_substr($e->getMessage(), 0, 200)));
        }
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(10)->timeout((int) config('content-studio.tiktok.timeout_seconds'))
            ->withOptions(['allow_redirects' => false]);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('content-studio.tiktok.api_base'), '/').$path;
    }
}
