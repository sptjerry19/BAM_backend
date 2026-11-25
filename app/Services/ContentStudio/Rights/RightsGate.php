<?php

namespace App\Services\ContentStudio\Rights;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\RightsStatus;
use App\Models\ContentStudio\ContentAsset;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\Video\VideoProducer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Decides whether media from a source may appear in a post, and is the only place
 * `rights_status` changes. A status alone is never enough: the evidence must cover
 * this platform, editing, commercial use (when required) and still be valid today.
 * Crediting, cropping, subtitles or new music never create a right.
 */
final class RightsGate
{
    private const EXPIRED = 'the permission has expired';

    private const AT_PROVIDER = [
        ContentStatus::Scheduled, ContentStatus::PublishUnknown, ContentStatus::Reconciliation, ContentStatus::Published, ContentStatus::Measured,
    ];

    public function __construct(
        private readonly ContentEventLogger $events,
        private readonly ContentStateMachine $states,
    ) {}

    /** @return list<string> why this source may NOT be published; empty = allowed */
    public function problems(ContentSource $source): array
    {
        if (! $source->rights_status->allowsPublishing()) {
            return ["rights_status is {$source->rights_status->value}"];
        }

        return $this->evidenceProblems((array) ($source->license_evidence_json ?? []));
    }

    /** May the source's own sound stay under the voice-over? (Music usually has its own owner.) */
    public function allowsOriginalAudio(ContentSource $source): bool
    {
        return $this->problems($source) === [] && ($source->license_evidence_json['allow_original_audio'] ?? false) === true;
    }

    /** Why an existing render may no longer be used because of the sound in it; null = fine. */
    public function audioProblem(ContentSource $source, array $manifest): ?string
    {
        return ($manifest['original_audio'] ?? false) && ! $this->allowsOriginalAudio($source)
            ? "the video contains the sound of source {$source->id}, which the permission does not cover"
            : null;
    }

    /**
     * Permissions run out by date without anybody touching them. Block what depends on a
     * source that no longer passes, and mark it expired when the date is the reason.
     *
     * @return list<int> ids of the items that were blocked
     */
    public function enforce(string $actor): array
    {
        $blocked = [];
        $allowed = array_map(fn (RightsStatus $s) => $s->value, array_filter(RightsStatus::cases(), fn (RightsStatus $s) => $s->allowsPublishing()));

        foreach (ContentSource::query()->whereIn('rights_status', $allowed)->get() as $source) {
            $problems = $this->problems($source);
            if ($problems === []) {
                continue;
            }
            $ids = in_array(self::EXPIRED, $problems, true)
                ? $this->change($source, RightsStatus::Expired, [], $actor)
                : DB::transaction(fn () => $this->blockDependants($source, $actor));
            array_push($blocked, ...$ids);
        }

        return $blocked;
    }

    /**
     * Change the rights of a source. Allowed statuses need complete evidence. Taking
     * rights away blocks every unpublished post that uses the source as media.
     *
     * @param  array<string, mixed>  $evidence
     * @return list<int> ids of the items that were blocked
     *
     * @throws RightsException
     */
    public function change(ContentSource $source, RightsStatus $status, array $evidence, string $actor): array
    {
        $evidence = array_intersect_key($evidence, array_flip([
            'granted_by', 'evidence', 'platforms', 'allow_edit', 'allow_commercial', 'allow_original_audio', 'expires_at', 'note',
        ]));

        if ($status->allowsPublishing()) {
            $problems = $this->evidenceProblems($evidence);
            if ($problems !== []) {
                throw new RightsException($problems);
            }
        }

        return DB::transaction(function () use ($source, $status, $evidence, $actor) {
            $before = $source->rights_status;
            $record = $evidence === [] ? $source->license_evidence_json : $evidence + ['verified_by' => $actor, 'verified_at' => now()->toIso8601String()];
            $source->forceFill(['rights_status' => $status, 'license_evidence_json' => $record])->save();
            $this->events->log('source.rights_changed', 'content_source', $source->id,
                ['from' => $before->value, 'to' => $status->value, 'evidence' => $record], $actor);

            if ($this->problems($source) !== []) {
                return $this->blockDependants($source, $actor);
            }

            // still usable, but perhaps no longer with its own sound
            return $this->allowsOriginalAudio($source) ? [] : $this->blockDependants($source, $actor, onlyWithOriginalAudio: true);
        });
    }

    /** @param array<string, mixed> $e @return list<string> */
    private function evidenceProblems(array $e): array
    {
        $problems = [];
        if (trim((string) ($e['granted_by'] ?? '')) === '') {
            $problems[] = 'granted_by is missing (who gave the right)';
        }
        if (trim((string) ($e['evidence'] ?? '')) === '') {
            $problems[] = 'evidence is missing (link to or description of the proof)';
        }
        $platform = (string) config('content-studio.channel.platform');
        if (! in_array($platform, array_map('strtolower', (array) ($e['platforms'] ?? [])), true)) {
            $problems[] = "the permission does not cover {$platform}";
        }
        if (($e['allow_edit'] ?? false) !== true) {
            $problems[] = 'editing (crop, subtitles, voice-over) is not permitted';
        }
        if (config('content-studio.reup.require_commercial') && ($e['allow_commercial'] ?? false) !== true) {
            $problems[] = 'commercial use is not permitted';
        }
        if (! empty($e['expires_at'])) {
            try {
                if (CarbonImmutable::parse((string) $e['expires_at'], (string) config('content-studio.timezone'))->endOfDay()->isPast()) {
                    $problems[] = self::EXPIRED;
                }
            } catch (Throwable) {
                $problems[] = 'expires_at is not a date';
            }
        }

        return $problems;
    }

    /** @return list<int> */
    private function blockDependants(ContentSource $source, string $actor, bool $onlyWithOriginalAudio = false): array
    {
        $blocked = [];
        $items = $source->items()->wherePivot('usage', 'asset')->get();

        foreach ($items as $item) {
            /** @var ContentItem $item */
            if ($onlyWithOriginalAudio && ! $this->renderUsesOriginalAudio($item)) {
                continue;
            }
            // whatever its status, a package already on disk must not be uploaded
            $this->markExportsRevoked($item, $source);

            if ($item->status->canTransitionTo(ContentStatus::Blocked)) {
                $this->states->transition($item, ContentStatus::Blocked, "blocked_rights: source {$source->id} may no longer be used this way", $actor);
                $blocked[] = $item->id;
            } elseif (in_array($item->status, self::AT_PROVIDER, true)) {
                // only the provider can take it down
                $this->events->log('source.rights_lost_after_publish', 'content_item', $item->id, ['source_id' => $source->id], $actor);
            }
        }

        return $blocked;
    }

    private function renderUsesOriginalAudio(ContentItem $item): bool
    {
        // resolved here: VideoProducer itself depends on this gate
        $producer = app(VideoProducer::class);

        return (bool) ($producer->readManifest($item, $producer->currentVersion($item))['original_audio'] ?? false);
    }

    /** A package waiting for manual upload must say plainly that it may not be posted. */
    private function markExportsRevoked(ContentItem $item, ContentSource $source): void
    {
        $exports = ContentAsset::query()->where('content_item_id', $item->id)->where('kind', 'export_package')->get();
        foreach ($exports as $export) {
            Storage::disk($export->storage_disk)->put(
                dirname($export->path).'/DO-NOT-POST.txt',
                "The rights to source {$source->id} were withdrawn. Do not upload this package.\n",
            );
        }
    }
}
