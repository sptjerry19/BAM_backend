<?php

namespace App\Services\ContentStudio\Publishing;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\PublicationStatus;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Ops\AutomationGate;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\Publishers\TikTok\TikTokAccount;
use App\Services\ContentStudio\Publishers\TikTok\TikTokApi;
use App\Services\ContentStudio\Publishers\TikTok\TikTokException;
use App\Services\ContentStudio\Quality\QualityGate;
use App\Services\ContentStudio\Render\RenderOutputs;
use Throwable;

/**
 * Sends the posts that are due. A publication is claimed before anything happens, so
 * two runs never send it twice; if we cannot tell whether TikTok took it, it becomes
 * `unknown` and is never sent again by itself.
 */
final class PublicationDispatcher
{
    public function __construct(
        private readonly AutomationGate $automation,
        private readonly TikTokAccount $account,
        private readonly TikTokApi $api,
        private readonly PublishOptions $options,
        private readonly PublicationMedia $media,
        private readonly QualityGate $gate,
        private readonly RenderOutputs $renders,
        private readonly ItemPublishState $state,
        private readonly ContentEventLogger $events,
    ) {}

    /** @return array{sent: int, missed: int, held: ?string, failed: int} */
    public function dispatchDue(int $limit = 5): array
    {
        $report = ['sent' => 0, 'missed' => $this->markMissed(), 'held' => null, 'failed' => 0];

        $due = ContentPublication::query()->where('status', PublicationStatus::Pending->value)
            ->where('scheduled_at', '<=', now())->orderBy('scheduled_at')->limit($limit)->get();
        if ($due->isEmpty()) {
            return $report;
        }
        if ($this->automation->isPaused()) {
            return ['held' => 'automation is paused'] + $report;
        }
        if (($problems = $this->account->health()['problems']) !== []) {
            return ['held' => implode('; ', $problems)] + $report;
        }

        foreach ($due as $publication) {
            $claimed = ContentPublication::query()->whereKey($publication->id)->where('status', PublicationStatus::Pending->value)
                ->update(['status' => PublicationStatus::Sending->value, 'sent_at' => now(), 'attempts' => $publication->attempts + 1, 'updated_at' => now()]);
            if ($claimed === 1) {
                $this->send($publication->refresh()) ? $report['sent']++ : $report['failed']++;
            }
        }

        return $report;
    }

    /** A post far past its time is not sent late: a person picks a new time. */
    private function markMissed(): int
    {
        $limit = now()->subMinutes((int) config('content-studio.publish.max_delay_minutes'));
        $late = ContentPublication::query()->where('status', PublicationStatus::Pending->value)->where('scheduled_at', '<', $limit)->get();

        foreach ($late as $publication) {
            $this->finish($publication, PublicationStatus::Missed, 'missed', 'Its time passed while nothing could send it.');
            $publication->item->update(['scheduled_at' => null]);
        }

        return $late->count();
    }

    private function send(ContentPublication $publication): bool
    {
        $item = $publication->item;
        if ($item->status !== ContentStatus::Ready) {
            $this->finish($publication, PublicationStatus::Cancelled, 'item_not_ready', "The item is {$item->status->value}.");

            return false;
        }
        $options = (array) $publication->options_json;
        $video = $item->content_type === RenderOutputs::VIDEO;

        // 1. everything that can be checked before TikTok is asked to do anything
        try {
            if ($item->brief_json['mock'] ?? false) {
                throw new PublishException('mock_content', 'A mock item cannot be published.');
            }
            $producer = $this->renders->for($item);
            if ($producer->currentVersion($item) !== (int) $options['render_version']) {
                throw new PublishException('content_changed', 'The content was rendered again after consent was given.');
            }
            $report = $this->gate->evaluate($item);
            $blocking = array_filter($report->failed(), fn ($c) => $c['severity'] === 'block');
            if ($blocking !== [] || array_diff(array_column($report->failed(), 'code'), (array) $options['accepted']) !== []) {
                throw new PublishException('quality_changed', $report->summary());
            }
            $names = $this->media->prepare($item, (int) $options['render_version']);
            $token = $this->account->accessToken();
            // the creator's settings may have changed since consent
            $creator = $this->api->creatorInfo($token);
            $duration = $video ? ($producer->readManifest($item, (int) $options['render_version'])['video']['duration'] ?? null) : null;
            $options = $this->options->validate($options + ['consent' => true], $creator, $video, $duration, (array) $options['accepted']);
        } catch (TikTokException $e) {
            $this->refused($publication, $e);

            return false;
        } catch (Throwable $e) {
            $code = $e instanceof PublishException ? $e->reasonCode : 'precheck';
            $this->finish($publication, PublicationStatus::Failed, $code, $e->getMessage());

            return false;
        }

        // 2. the request itself
        $this->state->walk($item, [ContentStatus::Scheduling], 'system');
        try {
            $urls = $this->media->urls($publication, $names);
            $publishId = $video
                ? $this->api->initVideo($token, $this->options->postInfo($options, true), $urls[0])
                : $this->api->initPhotos($token, $this->options->postInfo($options, false), $urls, $options['ai_generated']);
        } catch (TikTokException $e) {
            if ($e->kind === TikTokException::UNKNOWN) {
                $this->finish($publication, PublicationStatus::Unknown, $e->errorCode, $e->getMessage());
                $this->state->follow($item, [ContentStatus::PublishUnknown]);
            } else {
                $this->state->follow($item, [ContentStatus::Ready]);
                $this->refused($publication, $e);
            }

            return false;
        }

        $publication->update(['status' => PublicationStatus::Processing, 'publish_id' => $publishId, 'error_code' => null, 'error_message' => null]);
        $this->state->follow($item, [ContentStatus::Scheduled]);
        $this->events->log('publication.accepted', 'content_item', $item->id, ['publication_id' => $publication->id, 'publish_id' => $publishId]);

        return true;
    }

    /** TikTok said no, so nothing exists there: wait, ask for help, or give up. */
    private function refused(ContentPublication $publication, TikTokException $e): void
    {
        $again = $publication->attempts < (int) config('content-studio.publish.max_attempts');
        // a token revoked early: refresh once and let the next run try again
        if ($e->errorCode === 'access_token_invalid' && $publication->attempts === 1) {
            try {
                $this->account->accessToken(forceRefresh: true);
                $this->finish($publication, PublicationStatus::Pending, $e->errorCode, $e->getMessage());

                return;
            } catch (TikTokException $refresh) {
                $e = $refresh;
            }
        }

        $status = match ($e->kind) {
            TikTokException::RATE_LIMITED, TikTokException::TRANSIENT => $again ? PublicationStatus::Pending : PublicationStatus::Failed,
            TikTokException::CREDENTIALS, TikTokException::PERMISSIONS => PublicationStatus::Blocked,
            default => PublicationStatus::Failed,
        };
        $this->finish($publication, $status, $e->errorCode, $e->getMessage());
    }

    private function finish(ContentPublication $publication, PublicationStatus $status, string $code, string $message): void
    {
        $publication->update(['status' => $status, 'error_code' => mb_substr($code, 0, 80), 'error_message' => $this->events->scrub(mb_substr($message, 0, 1000))]);
        $this->events->log('publication.'.$status->value, 'content_item', $publication->content_item_id, ['publication_id' => $publication->id, 'code' => $code]);
    }
}
