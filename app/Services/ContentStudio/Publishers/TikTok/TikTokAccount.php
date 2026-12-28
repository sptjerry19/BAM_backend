<?php

namespace App\Services\ContentStudio\Publishers\TikTok;

use App\Models\ContentStudio\ContentChannel;
use App\Models\ContentStudio\ContentProviderCredential;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The connected TikTok account: authorisation, token refresh and what is missing. */
final class TikTokAccount
{
    public const PROVIDER = 'tiktok';

    private const STATE_PREFIX = 'content-studio:tiktok:state:';

    public function __construct(
        private readonly TikTokApi $api,
        private readonly ContentEventLogger $events,
    ) {}

    public function credential(): ?ContentProviderCredential
    {
        return ContentProviderCredential::query()
            ->where('channel_id', ContentChannel::default()->id)->where('provider', self::PROVIDER)->first();
    }

    /** @return list<string> settings that are still missing */
    public function configurationProblems(): array
    {
        $problems = [];
        if (! config('content-studio.tiktok.enabled')) {
            $problems[] = 'CONTENT_TIKTOK_ENABLED is false';
        }
        if ((string) config('services.tiktok.client_key') === '' || (string) config('services.tiktok.client_secret') === '') {
            $problems[] = 'TIKTOK_CLIENT_KEY / TIKTOK_CLIENT_SECRET are not set';
        }
        foreach (['redirect_uri' => 'TIKTOK_REDIRECT_URI', 'media_base_url' => 'TIKTOK_MEDIA_BASE_URL'] as $key => $name) {
            if (! str_starts_with((string) config("content-studio.tiktok.{$key}"), 'https://')) {
                $problems[] = "{$name} must be an https address";
            }
        }

        return $problems;
    }

    /** Everything the dashboard shows about readiness. Never contains a token. @return array<string, mixed> */
    public function health(): array
    {
        $problems = $this->configurationProblems();
        $credential = $this->credential();

        if ($credential === null) {
            $problems[] = 'no TikTok account is connected';
        } else {
            if (! in_array('video.publish', $credential->scopeList(), true)) {
                $problems[] = 'the connected account did not grant video.publish';
            }
            if ($credential->refresh_expires_at?->isPast()) {
                $problems[] = 'the authorisation has expired: connect the account again';
            }
        }

        return [
            'ready' => $problems === [],
            'problems' => $problems,
            'configured' => $this->configurationProblems() === [],
            'connected' => $credential !== null,
            'display_name' => $credential?->display_name,
            'scopes' => $credential?->scopeList() ?? [],
            'metrics_available' => $credential !== null && in_array('video.list', $credential->scopeList(), true),
            'access_expires_at' => $credential?->access_expires_at?->toIso8601String(),
            'refresh_expires_at' => $credential?->refresh_expires_at?->toIso8601String(),
            'refresh_expires_soon' => $credential?->refresh_expires_at?->lessThan(now()->addDays(14)) ?? false,
            'last_error' => $credential?->last_error,
        ];
    }

    /** The page where the account owner authorises the app. The state works once, for ten minutes. */
    public function authorizeUrl(string $actor): string
    {
        $problems = $this->configurationProblems();
        if ($problems !== []) {
            throw new TikTokException(TikTokException::INVALID, 'not_configured', implode('; ', $problems));
        }
        $state = Str::random(48);
        Cache::put(self::STATE_PREFIX.$state, $actor, now()->addMinutes(10));

        return config('content-studio.tiktok.authorize_url').'?'.http_build_query([
            'client_key' => config('services.tiktok.client_key'),
            'scope' => implode(',', (array) config('content-studio.tiktok.scopes')),
            'response_type' => 'code',
            'redirect_uri' => config('content-studio.tiktok.redirect_uri'),
            'state' => $state,
            'disable_auto_auth' => 1,
        ]);
    }

    /** @throws TikTokException */
    public function connect(string $code, string $state): ContentProviderCredential
    {
        $actor = $state === '' ? null : Cache::pull(self::STATE_PREFIX.$state);
        if ($actor === null) {
            throw new TikTokException(TikTokException::INVALID, 'bad_state', 'This authorisation link is not valid any more. Start again from the admin page.');
        }

        $token = $this->api->token([
            'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => (string) config('content-studio.tiktok.redirect_uri'),
        ]);

        $name = null;
        try {
            $name = $this->api->user($token['access_token'], ['open_id', 'display_name'])['display_name'] ?? null;
        } catch (TikTokException) {
            // the name is only decoration
        }

        $credential = ContentProviderCredential::updateOrCreate(
            ['channel_id' => ContentChannel::default()->id, 'provider' => self::PROVIDER],
            $this->tokenColumns($token) + ['open_id' => $token['open_id'] ?? null, 'display_name' => $name, 'connected_by' => $actor, 'last_error' => null],
        );
        $this->events->log('tiktok.connected', 'channel', $credential->channel_id, ['display_name' => $name, 'scopes' => $credential->scopes], $actor);

        return $credential;
    }

    /**
     * A valid access token, refreshed when it is about to expire. TikTok replaces the
     * refresh token on every refresh, so the row is locked while it happens.
     *
     * @throws TikTokException
     */
    public function accessToken(bool $forceRefresh = false): string
    {
        $credential = $this->credential()
            ?? throw new TikTokException(TikTokException::CREDENTIALS, 'not_connected', 'No TikTok account is connected.');

        if (! $forceRefresh && $credential->access_expires_at?->greaterThan(now()->addMinutes(5))) {
            return $credential->access_token;
        }

        $seen = $credential->access_token;
        $failure = null;
        $token = DB::transaction(function () use ($credential, $seen, &$failure) {
            $locked = ContentProviderCredential::query()->whereKey($credential->id)->lockForUpdate()->firstOrFail();
            // someone else refreshed while we waited for the lock
            if ($locked->access_token !== $seen && $locked->access_expires_at?->greaterThan(now()->addMinutes(5))) {
                return $locked->access_token;
            }
            try {
                $fresh = $this->api->token(['grant_type' => 'refresh_token', 'refresh_token' => $locked->refresh_token]);
            } catch (TikTokException $e) {
                // returned, not thrown, so the note about it is not rolled back
                $locked->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 500)])->save();
                $failure = $e;

                return null;
            }
            $locked->forceFill($this->tokenColumns($fresh) + ['last_error' => null])->save();

            return $locked->access_token;
        });

        return $token ?? throw $failure;
    }

    public function disconnect(string $actor): void
    {
        $credential = $this->credential();
        if ($credential === null) {
            return;
        }
        try {
            $this->api->revoke($credential->access_token);
        } catch (TikTokException) {
            // forgetting the tokens matters more than the provider's confirmation
        }
        $credential->delete();
        $this->events->log('tiktok.disconnected', 'channel', $credential->channel_id, [], $actor);
    }

    /** @param array<string, mixed> $token @return array<string, mixed> */
    private function tokenColumns(array $token): array
    {
        return [
            'access_token' => (string) $token['access_token'],
            'refresh_token' => (string) $token['refresh_token'],
            'access_expires_at' => now()->addSeconds((int) ($token['expires_in'] ?? 0)),
            'refresh_expires_at' => now()->addSeconds((int) ($token['refresh_expires_in'] ?? 0)),
        ] + (isset($token['scope']) ? ['scopes' => (string) $token['scope']] : []);
    }
}
