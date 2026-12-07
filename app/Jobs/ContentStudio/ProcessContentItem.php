<?php

namespace App\Jobs\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\RunStatus;
use App\Services\ContentStudio\Pipeline\CarouselPipeline;
use App\Services\ContentStudio\Pipeline\StepRunner;
use App\Services\ContentStudio\State\ContentStateMachine;

/**
 * Produces ONE carousel end to end: verify -> render -> quality check -> export.
 *
 * Every step goes through StepRunner, so the whole job can be delivered twice,
 * killed half way or re-sent by content:recover and still do each thing once.
 * A step's verdict ("blocked", "needs review") is a normal result, not an exception:
 * the item is settled and the run ends cleanly.
 *
 * With the playwright driver the job runs on the media queue (the only place
 * Chromium exists); with gd it runs on the normal content queue.
 */
class ProcessContentItem extends ItemPipelineJob
{
    public function __construct(string $runId)
    {
        parent::__construct($runId);
        $this->timeout = config('content-studio.render.driver') === 'playwright' ? 900 : 180;
    }

    protected function route(): void
    {
        if (config('content-studio.render.driver') === 'playwright') {
            $this->onConnection(config('content-studio.queues.media_connection'))->onQueue(config('content-studio.queues.media'));

            return;
        }
        parent::route();
    }

    public function handle(StepRunner $runner, CarouselPipeline $pipeline, ContentStateMachine $states): void
    {
        if (($loaded = $this->load()) === null) {
            return;
        }
        [$run, $item] = $loaded;

        // 1. verify -----------------------------------------------------------------
        $verify = $this->execute($runner, $run, 'verify', fn () => $pipeline->verify($item));
        if (! $verify->isCompleted()) {
            return;
        }
        if ($verify->output['verdict'] !== 'ok') {
            $this->settle($states, $item, ContentStatus::Blocked, (string) $verify->output['reason'], $run);

            return;
        }
        if (($item = $this->advance($states, $item, ContentStatus::Scripted, $run)) === null) {
            return;
        }

        // 2. render -----------------------------------------------------------------
        if (($item = $this->advance($states, $item, ContentStatus::Producing, $run)) === null) {
            return;
        }
        $render = $this->execute($runner, $run, 'render', fn () => $pipeline->render($item), ['expected_output' => $pipeline->expectedRenderOutput($item)]);
        if (! $render->isCompleted()) {
            return;
        }

        // 3. quality check ----------------------------------------------------------------
        if (($item = $this->advance($states, $item, ContentStatus::QualityCheck, $run)) === null) {
            return;
        }
        $quality = $this->execute($runner, $run, 'quality_check', fn () => $pipeline->quality($item));
        if (! $quality->isCompleted()) {
            return;
        }
        $verdict = $quality->output['verdict'];
        if ($verdict !== 'ready') {
            $status = $verdict === 'needs_review' ? ContentStatus::NeedsReview : ContentStatus::Blocked;
            $this->settle($states, $item, $status, (string) $quality->output['summary'], $run);

            return;
        }
        if ($item->brief_json['web_review_required'] ?? false) {
            $this->settle($states, $item, ContentStatus::NeedsReview, __('messages.content_studio.review_required'), $run);

            return;
        }
        if (($item = $this->advance($states, $item, ContentStatus::Ready, $run)) === null) {
            return;
        }

        // 4. export ---------------------------------------------------------------------------
        $export = $this->execute($runner, $run, 'export', fn () => $pipeline->export($item));
        if ($export->isCompleted()) {
            $run->fresh()->markFinished(RunStatus::Succeeded);
        }
    }
}
