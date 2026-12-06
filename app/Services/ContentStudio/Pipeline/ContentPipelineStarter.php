<?php

namespace App\Services\ContentStudio\Pipeline;

use App\Enums\ContentStudio\RunStatus;
use App\Jobs\ContentStudio\PrepareVideoTranscript;
use App\Jobs\ContentStudio\ProcessContentItem;
use App\Jobs\ContentStudio\RenderVideoItem;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPipelineRun;
use App\Services\ContentStudio\Render\RenderOutputs;

final class ContentPipelineStarter
{
    public const PIPELINE = 'carousel';

    public const VIDEO_PIPELINE = 'video';

    public function __construct(private readonly StepDispatcher $dispatcher) {}

    /** Start the pipeline that fits the item. An item with an unfinished run never gets a second one. */
    public function start(ContentItem $item, bool $renderVideoOnly = false): ContentPipelineRun
    {
        $video = $item->content_type === RenderOutputs::VIDEO;
        $pipeline = $video ? self::VIDEO_PIPELINE : self::PIPELINE;

        $existing = ContentPipelineRun::query()
            ->where('content_item_id', $item->id)
            ->where('pipeline', $pipeline)
            ->whereIn('status', [RunStatus::Pending->value, RunStatus::Running->value])
            ->latest('created_at')
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        $run = ContentPipelineRun::start($item, $pipeline);
        $job = $video ? ($renderVideoOnly ? RenderVideoItem::class : PrepareVideoTranscript::class) : ProcessContentItem::class;
        $this->dispatcher->dispatch($run, $job, [$run->id]);

        return $run;
    }
}
