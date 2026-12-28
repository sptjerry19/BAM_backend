<?php

namespace App\Services\ContentStudio\Publishing;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\Publishers\TikTok\TikTokAccount;
use App\Services\ContentStudio\Publishers\TikTok\TikTokApi;
use App\Services\ContentStudio\Publishers\TikTok\TikTokException;

/**
 * Reads back what TikTok says happened. "Published" is only ever set from its answer.
 * It runs also while automation is paused: reading changes nothing at the provider.
 */
final class PublicationSync
{
    public function __construct(
        private readonly TikTokAccount $account,
        private readonly TikTokApi $api,
        private readonly ItemPublishState $state,
        private readonly ContentEventLogger $events,
    ) {}

    /** @return array{published: int, failed: int, unknown: int, post_ids: int, errors: list<string>} */
    public function sync(): array
    {
        $report = ['published' => 0, 'failed' => 0, 'unknown' => $this->releaseStuck(), 'post_ids' => 0, 'errors' => []];

        $waitHours = (int) config('content-studio.publish.post_id_wait_hours');
        $open = ContentPublication::query()->where('provider', TikTokAccount::PROVIDER)->whereNotNull('publish_id')
            ->where(fn ($q) => $q->where('status', PublicationStatus::Processing->value)
                // the public post id appears only after TikTok's moderation
                ->orWhere(fn ($p) => $p->where('status', PublicationStatus::Published->value)->whereNull('provider_post_id')->where('published_at', '>=', now()->subHours($waitHours))))
            ->orderBy('id')->limit(25)->get();

        foreach ($open as $publication) {
            try {
                $token = $this->account->accessToken();
                $answer = $this->api->status($token, (string) $publication->publish_id);
            } catch (TikTokException $e) {
                $report['errors'][] = "publication {$publication->id}: {$e->getMessage()}";
                $this->expire($publication, $report);
                if (in_array($e->kind, [TikTokException::CREDENTIALS, TikTokException::RATE_LIMITED], true)) {
                    break; // the next calls would fail the same way
                }

                continue;
            }
            $this->apply($publication, $answer, $token, $report);
        }

        return $report;
    }

    /** @param array<string, mixed> $answer @param array<string, mixed> $report */
    private function apply(ContentPublication $publication, array $answer, string $token, array &$report): void
    {
        $status = (string) ($answer['status'] ?? '');
        $postId = (string) (((array) ($answer['publicaly_available_post_id'] ?? []))[0] ?? '');

        if ($status === 'PUBLISH_COMPLETE') {
            if ($publication->status === PublicationStatus::Processing) {
                $publication->update(['status' => PublicationStatus::Published, 'published_at' => now()]);
                $this->state->follow($publication->item, [ContentStatus::Published]);
                $this->events->log('publication.published', 'content_item', $publication->content_item_id, ['publication_id' => $publication->id]);
                $report['published']++;
            }
            if ($postId !== '' && $publication->provider_post_id === null) {
                $publication->update(['provider_post_id' => $postId, 'public_url' => $this->shareUrl($token, $postId)]);
                $report['post_ids']++;
            }

            return;
        }

        if ($status === 'FAILED' && $publication->status === PublicationStatus::Processing) {
            $reason = (string) ($answer['fail_reason'] ?? 'unknown');
            $publication->update(['status' => PublicationStatus::Failed, 'error_code' => mb_substr($reason, 0, 80), 'error_message' => "TikTok could not process the post: {$reason}"]);
            $this->state->follow($publication->item, [ContentStatus::Ready]);
            $publication->item->fresh()->update(['scheduled_at' => null]);
            $this->events->log('publication.failed', 'content_item', $publication->content_item_id, ['publication_id' => $publication->id, 'code' => $reason]);
            $report['failed']++;

            return;
        }

        $this->expire($publication, $report);
    }

    /** Processing for far too long: stop assuming and ask a person. @param array<string, mixed> $report */
    private function expire(ContentPublication $publication, array &$report): void
    {
        $limit = now()->subHours((int) config('content-studio.publish.processing_timeout_hours'));
        if ($publication->status === PublicationStatus::Processing && $publication->sent_at?->lessThan($limit)) {
            $publication->update(['status' => PublicationStatus::Unknown, 'error_code' => 'processing_timeout', 'error_message' => 'TikTok has not reported a result. Check the account.']);
            $this->state->follow($publication->item, [ContentStatus::PublishUnknown]);
            $report['unknown']++;
        }
    }

    /** A run that died between claiming and recording the answer: the request may have gone out. */
    private function releaseStuck(): int
    {
        $limit = now()->subMinutes((int) config('content-studio.publish.stuck_sending_minutes'));
        $stuck = ContentPublication::query()->where('status', PublicationStatus::Sending->value)->where('updated_at', '<', $limit)->get();

        foreach ($stuck as $publication) {
            $item = $publication->item;
            if ($item->status === ContentStatus::Ready) {
                // it never reached the request: the item is moved to scheduling just before it
                $publication->update(['status' => PublicationStatus::Pending]);

                continue;
            }
            $publication->update(['status' => PublicationStatus::Unknown, 'error_code' => 'interrupted', 'error_message' => 'The sender stopped before recording the answer. Check the account.']);
            $this->state->follow($item, [ContentStatus::PublishUnknown]);
        }

        return $stuck->where('status', PublicationStatus::Unknown)->count();
    }

    private function shareUrl(string $token, string $postId): ?string
    {
        if (! in_array('video.list', $this->account->credential()?->scopeList() ?? [], true)) {
            return null;
        }
        try {
            $url = (string) ($this->api->videos($token, [$postId])[0]['share_url'] ?? '');
        } catch (TikTokException) {
            return null;
        }

        return str_starts_with($url, 'https://') ? mb_substr($url, 0, 500) : null;
    }
}
