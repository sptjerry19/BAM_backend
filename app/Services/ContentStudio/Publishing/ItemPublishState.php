<?php

namespace App\Services\ContentStudio\Publishing;

use App\Enums\ContentStudio\ContentStatus;
use App\Models\ContentStudio\ContentItem;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\State\InvalidContentTransition;
use App\Services\ContentStudio\State\StaleContentItem;

/** Moves an item along the publishing statuses, one validated transition at a time. */
final class ItemPublishState
{
    public function __construct(
        private readonly ContentStateMachine $states,
        private readonly ContentEventLogger $events,
    ) {}

    /** @param list<ContentStatus> $path */
    public function walk(ContentItem $item, array $path, string $actor, ?string $reason = null): ContentItem
    {
        $item = $item->fresh();
        foreach ($path as $status) {
            if ($item->status !== $status) {
                $item = $this->states->transition($item, $status, $reason, $actor);
            }
        }

        return $item;
    }

    /**
     * Like walk(), for background work that reports what already happened: if a person
     * changed the item meanwhile, note it instead of failing.
     *
     * @param  list<ContentStatus>  $path
     */
    public function follow(ContentItem $item, array $path, string $actor = 'system'): void
    {
        try {
            $this->walk($item, $path, $actor);
        } catch (InvalidContentTransition|StaleContentItem $e) {
            $this->events->log('publish.item_not_moved', 'content_item', $item->id, ['why' => $e->getMessage()], $actor);
        }
    }
}
