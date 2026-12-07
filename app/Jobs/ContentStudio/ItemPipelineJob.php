<?php

namespace App\Jobs\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\RunStatus;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPipelineRun;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\State\InvalidContentTransition;
use App\Services\ContentStudio\State\StaleContentItem;

/**
 * A job that moves one content item through its pipeline. It never fights a person:
 * if the item was cancelled or changed by someone else, the run simply ends.
 */
abstract class ItemPipelineJob extends ContentStepJob
{
    public function __construct(public readonly string $runId)
    {
        parent::__construct();
    }

    /** @return array{0: ContentPipelineRun, 1: ContentItem}|null null when there is nothing left to do */
    protected function load(): ?array
    {
        $run = ContentPipelineRun::findOrFail($this->runId);
        $item = $run->item;
        if ($item === null || $run->status->isFinished()) {
            return null;
        }
        if ($item->status->isTerminal()) {
            $this->abandon($run);

            return null;
        }

        return [$run, $item];
    }

    /**
     * The item was cancelled or moved by someone else: end the run. Leaving it "running"
     * would make content:recover re-send this job forever.
     */
    protected function abandon(ContentPipelineRun $run): void
    {
        $fresh = $run->fresh();
        if ($fresh !== null && ! $fresh->status->isFinished()) {
            $fresh->markFinished(RunStatus::Cancelled, 'The item was cancelled or changed by someone else.');
        }
    }

    /** Walk the item forward; null (and the run is closed) if it was cancelled or changed under us. */
    protected function advance(ContentStateMachine $states, ContentItem $item, ContentStatus $target, ContentPipelineRun $run): ?ContentItem
    {
        $item = $item->fresh();
        if ($item !== null && ! $item->status->isTerminal()) {
            try {
                return $states->advanceTo($item, $target, 'system', $run->trace_id);
            } catch (StaleContentItem|InvalidContentTransition) {
                // an admin moved it (cancel, approve...): do not fight them
            }
        }
        $this->abandon($run);

        return null;
    }

    /** Put the item into its final state for this run and end the run cleanly. */
    protected function settle(ContentStateMachine $states, ContentItem $item, ContentStatus $status, string $reason, ContentPipelineRun $run): void
    {
        $item = $item->fresh();
        if ($item !== null && ! $item->status->isTerminal()) {
            try {
                $states->settle($item, $status, mb_substr($reason, 0, 250), 'system', $run->trace_id);
            } catch (StaleContentItem|InvalidContentTransition) {
                // already moved by someone else
            }
        }
        $run->fresh()->markFinished(RunStatus::Succeeded);
    }
}
